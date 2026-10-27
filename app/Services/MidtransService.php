<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Klien Midtrans Snap.
 *
 * Perbedaan penting dibanding sandbox iPaymu: sandbox Midtrans benar-benar
 * dapat diselesaikan (GoPay Simulator, VA simulator, QRIS simulator, kartu
 * uji), sehingga alur bayar bisa didemokan sampai pesanan berubah status.
 *
 * Autentikasi: HTTP Basic dengan Server Key sebagai username dan password
 * kosong. Signature notifikasi memakai SHA-512 dari
 * order_id + status_code + gross_amount + server_key.
 */
class MidtransService
{
    public function enabled(): bool
    {
        return filled(config('midtrans.server_key'));
    }

    public function isProduction(): bool
    {
        return (bool) config('midtrans.is_production', false);
    }

    public function snapEndpoint(): string
    {
        return (string) (config('midtrans.snap_url')
            ?: ($this->isProduction()
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions'));
    }

    public function apiEndpoint(string $path): string
    {
        $base = (string) (config('midtrans.api_url')
            ?: ($this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com'));

        return rtrim($base, '/').'/'.ltrim($path, '/');
    }

    /**
     * Buat transaksi Snap dan kembalikan URL halaman bayar Midtrans.
     *
     * @return array{order_id: string, token: ?string, redirect_url: string}|null
     */
    public function createTransaction(Order $order, string $finishUrl, string $errorUrl, string $unfinishUrl): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $order->loadMissing(['items', 'user']);

        $grossAmount = (int) round((float) $order->total);

        if ($grossAmount <= 0) {
            return null;
        }

        // order_id Midtrans wajib unik per transaksi. Nomor pesanan diberi
        // akhiran singkat supaya percobaan ulang tidak ditolak sebagai
        // "duplicate order id", dan tetap bisa dipetakan balik saat callback.
        $orderId = $order->order_number.'-'.strtoupper(Str::random(4));

        $body = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'callbacks' => [
                'finish' => $finishUrl,
                'error' => $errorUrl,
                'unfinish' => $unfinishUrl,
            ],
        ];

        $items = $this->itemDetails($order, $grossAmount);

        if ($items !== []) {
            $body['item_details'] = $items;
        }

        $customer = $this->customerDetails($order);

        if ($customer !== []) {
            $body['customer_details'] = $customer;
        }

        try {
            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('midtrans.timeout', 20))
                ->post($this->snapEndpoint(), $body);
        } catch (\Throwable $e) {
            Log::warning('Midtrans: permintaan Snap gagal — '.$e->getMessage());

            return null;
        }

        $data = $response->json();

        if (! $response->successful() || ! is_array($data) || blank($data['redirect_url'] ?? null)) {
            Log::warning('Midtrans menolak pembuatan transaksi.', [
                'order' => $order->order_number,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);

            return null;
        }

        return [
            'order_id' => $orderId,
            'token' => $data['token'] ?? null,
            'redirect_url' => (string) $data['redirect_url'],
        ];
    }

    /**
     * Cek status transaksi langsung ke API Midtrans (GET /v2/{order_id}/status).
     * Dipakai saat pembeli kembali ke aplikasi supaya status tetap benar
     * meski Notification URL belum dipasang di dashboard.
     */
    public function transactionStatus(?string $orderId): ?array
    {
        if (! $this->enabled() || blank($orderId)) {
            return null;
        }

        try {
            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->acceptJson()
                ->timeout((int) config('midtrans.timeout', 20))
                ->get($this->apiEndpoint('v2/'.rawurlencode((string) $orderId).'/status'));
        } catch (\Throwable $e) {
            Log::warning('Midtrans: cek status gagal — '.$e->getMessage());

            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    /**
     * Verifikasi signature_key notifikasi (SHA-512).
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '' || blank($payload['signature_key'] ?? null) || blank($payload['order_id'] ?? null)) {
            return false;
        }

        $expected = hash('sha512', $this->signatureSource($payload).$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    /**
     * Sumber hash signature. gross_amount harus dipakai persis seperti yang
     * dikirim Midtrans (biasanya string "36000.00"); nilai numerik dari JSON
     * dinormalisasi ke dua desimal agar hash tetap cocok.
     */
    public function signatureSource(array $payload): string
    {
        $gross = $payload['gross_amount'] ?? '';

        if (is_int($gross) || is_float($gross)) {
            $gross = number_format((float) $gross, 2, '.', '');
        }

        return (string) ($payload['order_id'] ?? '')
            .(string) ($payload['status_code'] ?? '')
            .(string) $gross;
    }

    /**
     * Transaksi lunas? capture harus lolos fraud check; settlement selalu lunas.
     */
    public function isPaid(array $payload): bool
    {
        $status = strtolower((string) ($payload['transaction_status'] ?? ''));

        if (! in_array($status, ['capture', 'settlement'], true)) {
            return false;
        }

        if ($status === 'settlement') {
            return true;
        }

        $fraud = strtolower((string) ($payload['fraud_status'] ?? ''));

        return $fraud === '' || $fraud === 'accept';
    }

    /**
     * Label kanal pembayaran yang ramah dibaca pada halaman pesanan.
     */
    public function channelLabel(?string $paymentType): ?string
    {
        if (blank($paymentType)) {
            return null;
        }

        $type = strtolower(trim((string) $paymentType));

        return match (true) {
            str_starts_with($type, 'gopay') => 'GOPAY',
            str_starts_with($type, 'shopeepay') => 'SHOPEEPAY',
            str_starts_with($type, 'qris') => 'QRIS',
            str_starts_with($type, 'credit_card') => 'KARTU KREDIT',
            $type === 'echannel' => 'MANDIRI BILL',
            str_starts_with($type, 'bank_transfer'), str_starts_with($type, 'bca_va'),
            str_starts_with($type, 'bni_va'), str_starts_with($type, 'bri_va'),
            str_starts_with($type, 'permata_va'), str_starts_with($type, 'cimb_va') => 'VIRTUAL ACCOUNT',
            $type === 'cstore' => 'GERAI RETAIL',
            str_starts_with($type, 'akulaku') => 'AKULAKU',
            default => strtoupper($type),
        };
    }

    /**
     * Nomor VA / kode bayar dari payload status Midtrans, bila ada.
     */
    public function virtualAccountNumber(array $data): ?string
    {
        $va = $data['va_numbers'][0]['va_number'] ?? null;

        if (is_string($va) && $va !== '') {
            return $va;
        }

        if (! empty($data['permata_va_number'])) {
            return (string) $data['permata_va_number'];
        }

        if (! empty($data['bill_key']) && ! empty($data['biller_code'])) {
            return $data['biller_code'].'-'.$data['bill_key'];
        }

        return null;
    }

    /**
     * Rincian barang. Hanya dikirim bila jumlahnya persis sama dengan
     * gross_amount — Midtrans menolak transaksi bila total item berbeda.
     *
     * @return list<array{id: string, name: string, price: int, quantity: int}>
     */
    private function itemDetails(Order $order, int $grossAmount): array
    {
        $items = [];
        $sum = 0;

        foreach ($order->items as $item) {
            $price = (int) round((float) $item->price);
            $quantity = (int) $item->quantity;

            if ($price < 0 || $quantity < 1) {
                continue;
            }

            $items[] = [
                'id' => (string) ($item->product_id ?: 'ITEM'),
                'name' => Str::limit((string) $item->product_name, 50, ''),
                'price' => $price,
                'quantity' => $quantity,
            ];

            $sum += $price * $quantity;
        }

        $shipping = (int) round((float) $order->shipping_cost);

        if ($items !== [] && $shipping > 0) {
            $items[] = [
                'id' => 'ONGKIR',
                'name' => Str::limit('Ongkos kirim '.$order->courier.' '.$order->courier_service, 50, ''),
                'price' => $shipping,
                'quantity' => 1,
            ];

            $sum += $shipping;
        }

        return $sum === $grossAmount ? $items : [];
    }

    /**
     * @return array<string, string>
     */
    private function customerDetails(Order $order): array
    {
        $address = is_array($order->shipping_address) ? $order->shipping_address : [];

        $name = trim((string) ($address['recipient_name'] ?? '')) ?: trim((string) ($order->user?->name ?? ''));
        $email = trim((string) ($order->user?->email ?? ''));
        $phone = (string) preg_replace('/\D+/', '', (string) ($address['phone'] ?? $order->user?->phone ?? ''));

        $details = [];

        if ($name !== '') {
            $details['first_name'] = Str::limit($name, 50, '');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $details['email'] = $email;
        }

        if ($phone !== '') {
            $details['phone'] = $phone;
        }

        return $details;
    }
}
