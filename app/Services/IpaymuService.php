<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien iPaymu API v2 (Sandbox/Production).
 *
 * Autentikasi request memakai formula resmi:
 *   bodyHash = lowercase hex SHA-256 dari string JSON yang benar-benar dikirim
 *   stringToSign = "METHOD:VA:bodyHash:APIKey"
 *   signature = HMAC-SHA256(stringToSign, APIKey)  -> header "signature"
 *
 * Callback (notify) dari iPaymu diverifikasi terpisah dengan nomor VA
 * sebagai secret key atas payload ternormalisasi.
 */
class IpaymuService
{
    /**
     * Integrasi aktif hanya bila kredensial sandbox sudah diisi di .env.
     */
    public function enabled(): bool
    {
        return filled(config('ipaymu.va')) && filled(config('ipaymu.api_key'));
    }

    /**
     * Bangun header autentikasi iPaymu. Body harus berupa string JSON
     * yang sama persis dengan yang dikirim agar signature cocok.
     */
    public function headers(string $method, string $bodyJson): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'va' => (string) config('ipaymu.va'),
            'signature' => $this->signature($method, $bodyJson),
            'timestamp' => now('Asia/Jakarta')->format('YmdHis'),
        ];
    }

    public function signature(string $method, string $bodyJson): string
    {
        $va = (string) config('ipaymu.va');
        $apiKey = (string) config('ipaymu.api_key');
        $bodyHash = strtolower(hash('sha256', $bodyJson));
        $stringToSign = strtoupper($method).':'.$va.':'.$bodyHash.':'.$apiKey;

        return hash_hmac('sha256', $stringToSign, $apiKey);
    }

    /**
     * Buat sesi pembayaran hosted checkout (POST /payment).
     *
     * Catatan: /payment TIDAK mengembalikan TransactionId (hanya SessionID dan
 * Url), sehingga 'transaction_id' biasanya null. TrxID baru diketahui dari
 * callback iPaymu.
 *
 * Mengembalikan ['url' => ..., 'session_id' => ..., 'transaction_id' => ...]
     * atau null bila kredensial kosong / API gagal — alur checkout tetap
     * berjalan tanpa iPaymu pada kasus kegagalan.
     */
    public function createPayment(Order $order, string $returnUrl, string $cancelUrl, string $notifyUrl): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $order->loadMissing('items');

        $body = [
            'product' => [],
            'qty' => [],
            'price' => [],
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl,
            'notifyUrl' => $notifyUrl,
            'referenceId' => $order->order_number,
            // Masa berlaku sesi supaya transaksi lama tidak menggantung selamanya.
            'expired' => max(1, (int) config('ipaymu.expired', 24)),
            'expiredType' => (string) config('ipaymu.expired_type', 'hours'),
        ] + $this->buyerPayload($order);

        foreach ($order->items as $item) {
            $body['product'][] = (string) $item->product_name;
            $body['qty'][] = (int) $item->quantity;
            $body['price'][] = (int) round((float) $item->price);
        }

        // Ongkir ikut terhitung supaya nominal di iPaymu sama dengan total pesanan.
        if ((float) $order->shipping_cost > 0) {
            $body['product'][] = 'Ongkos kirim ('.$order->courier.' '.$order->courier_service.')';
            $body['qty'][] = 1;
            $body['price'][] = (int) round((float) $order->shipping_cost);
        }

        if ($body['product'] === []) {
            return null;
        }

        $json = $this->encode($body);

        return $this->post('/payment', $json);
    }

    /**
     * Apakah integrasi diarahkan ke lingkungan sandbox iPaymu.
     * Dipakai untuk menampilkan panduan pengujian di antarmuka.
     */
    public function isSandbox(): bool
    {
        return (bool) config('ipaymu.is_sandbox', true);
    }

    /**
     * Data pembeli untuk request /payment.
     *
     * Tanpa field ini, halaman bayar iPaymu meminta pembeli mengisi
     * nama/nomor/email sendiri dan tombol bayar tetap terkunci sampai
     * terisi. Nilai yang kosong atau tidak valid sengaja dihilangkan
     * agar iPaymu tidak menolak request.
     */
    private function buyerPayload(Order $order): array
    {
        $order->loadMissing('user');

        $address = is_array($order->shipping_address) ? $order->shipping_address : [];

        $name = trim((string) ($address['recipient_name'] ?? '')) ?: trim((string) ($order->user?->name ?? ''));
        $phone = (string) preg_replace('/\D+/', '', (string) ($address['phone'] ?? ''));

        if ($phone === '') {
            $phone = (string) preg_replace('/\D+/', '', (string) ($order->user?->phone ?? ''));
        }

        $email = trim((string) ($order->user?->email ?? ''));

        $payload = [];

        if ($name !== '') {
            $payload['buyerName'] = $name;
        }

        if ($phone !== '') {
            $payload['buyerPhone'] = $phone;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $payload['buyerEmail'] = $email;
        }

        return $payload;
    }

    /**
     * Cek status transaksi (POST /transaction).
     *
     * Parameter menerima TransactionId ATAU SessionId (UUID) — keduanya
     * terverifikasi terhadap API sandbox. Pengecekan cast ke int dihapus karena
     * UUID SessionId di-cast menjadi 0 dan membuat pengecekan status gagal
     * diam-diam (POST /payment tidak pernah mengembalikan TransactionId).
     *
     * Mengembalikan Data respons, atau null bila tidak dapat diverifikasi.
     */
    public function checkTransaction(int|string|null $transactionId): ?array
    {
        if (! $this->enabled() || blank($transactionId)) {
            return null;
        }

        $json = $this->encode(['transactionId' => (string) $transactionId]);

        $data = $this->post('/transaction', $json);

        return $data['data'] ?? null;
    }

    /**
     * Verifikasi header X-Signature pada callback iPaymu.
     *
     * Langkah sesuai dokumentasi: buang field "signature", normalisasi tipe,
     * tambahkan additional_info bila hilang, ksort (A-Z, case sensitive),
     * encode JSON (PHP meng-escape "/" alami, sama seperti ketentuan iPaymu),
     * lalu HMAC-SHA256 dengan nomor VA sebagai secret key.
     */
    public function verifyCallback(array $payload, ?string $signature): bool
    {
        if (blank($signature) || ! $this->enabled()) {
            return false;
        }

        $expected = $this->callbackSignature($payload);

        return hash_equals($expected, $signature);
    }

    public function callbackSignature(array $payload): string
    {
        unset($payload['signature']);

        $asInteger = ['trx_id', 'status_code', 'transaction_status_code', 'paid_off'];
        $normalized = [];

        foreach ($payload as $key => $value) {
            if ($key === 'is_escrow') {
                $normalized[$key] = in_array($value, [true, 'true', '1', 1, 'yes'], true);
            } elseif (in_array($key, $asInteger, true)) {
                $normalized[$key] = (int) $value;
            } elseif ($key === 'additional_info') {
                if (is_string($value)) {
                    $value = json_decode($value, true);
                }
                $normalized[$key] = is_array($value) ? array_values($value) : [];
            } elseif (is_array($value)) {
                $normalized[$key] = $value;
            } elseif ($value === null) {
                // Penting: field form yang kosong (mis. payment_no=, buyer_name=)
                // diubah Laravel menjadi null oleh middleware ConvertEmptyStringsToNull.
                // iPaymu menandatangani nilai kosong sebagai string kosong "", bukan
                // literal "null" — memakai literal "null" membuat seluruh callback ASLI
                // iPaymu ditolak 400 Invalid Signature.
                $normalized[$key] = '';
            } else {
                $normalized[$key] = (string) $value;
            }
        }

        if (! array_key_exists('additional_info', $normalized)) {
            $normalized['additional_info'] = [];
        }

        ksort($normalized);

        $json = json_encode($normalized);

        return hash_hmac('sha256', $json, (string) config('ipaymu.va'));
    }

    /**
     * Interpretasi payload callback: apakah transaksi sudah lunas?
     */
    public function isPaid(array $payload): bool
    {
        $statusCode = (int) ($payload['status_code'] ?? 0);

        if ($statusCode === 1 || $statusCode === 6) {
            return true;
        }

        $transactionStatusCode = (int) ($payload['transaction_status_code'] ?? 0);

        return $transactionStatusCode === 1
            || strtolower((string) ($payload['status'] ?? '')) === 'berhasil'
            || strtolower((string) ($payload['paid_status'] ?? '')) === 'paid';
    }

    /**
     * Interpretasi respons cek transaksi (POST /transaction):
     * Data.Status = 1 / StatusDesc "Berhasil" / PaidStatus "paid".
     */
    public function isPaidResponse(array $data): bool
    {
        if ((int) ($data['Status'] ?? 0) === 1) {
            return true;
        }

        return strtolower((string) ($data['StatusDesc'] ?? '')) === 'berhasil'
            || strtolower((string) ($data['PaidStatus'] ?? '')) === 'paid';
    }

    /**
     * Serialisasi body request.
     *
     * JSON_UNESCAPED_SLASHES WAJIB: contoh resmi iPaymu memakai
     * json_encode($body, JSON_UNESCAPED_SLASHES) dan iPaymu menormalisasi
     * ulang body sebelum menghitung hash — "https:\/\/..." membuat hash
     * berbeda dan memicu 401 unauthorized signature.
     * UNESCAPED_UNICODE dipakai agar nama produk non-ASCII ikut identik.
     */
    private function encode(array $body): string
    {
        return json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Request JSON umum. Gagal-lemah: semua kegagalan dicatat dan bernilai null.
     */
    private function post(string $path, string $json): ?array
    {
        try {
            $response = Http::withHeaders($this->headers('POST', $json))
                ->timeout((int) config('ipaymu.timeout', 20))
                ->withBody($json, 'application/json')
                ->post(rtrim((string) config('ipaymu.base_url'), '/').$path);
        } catch (\Throwable $e) {
            Log::warning('iPaymu request gagal: '.$path.' — '.$e->getMessage());

            return null;
        }

        return $this->interpret($response, $path);
    }

    private function interpret(ClientResponse $response, string $path): ?array
    {
        $payload = $response->json();

        if (! is_array($payload)) {
            Log::warning('iPaymu respons tidak valid: '.$path.' ('.$response->status().')');

            return null;
        }

        $status = (int) ($payload['Status'] ?? 0);

        if ($status !== 200) {
            Log::warning('iPaymu menolak request: '.$path.' — '.json_encode($payload));

            return null;
        }

        return [
            'url' => $this->pick($payload['Data'] ?? [], ['Url', 'url']),
            'session_id' => $this->pick($payload['Data'] ?? [], ['SessionID', 'SessionId', 'sessionId']),
            'transaction_id' => $this->pick($payload['Data'] ?? [], ['TransactionId', 'transactionId']),
            'data' => is_array($payload['Data'] ?? null) ? $payload['Data'] : [],
        ];
    }

    /**
     * Ambil nilai dari array dengan kandidat nama key (kasus penulisan
     * dokumentasi dan SDK resmi iPaymu berbeda: SessionID vs SessionId).
     */
    private function pick(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return null;
    }
}
