<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\IpaymuService;
use App\Services\MidtransService;
use App\Services\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Titik masuk seluruh pembayaran.
 *
 *  - pay()            : memilih gateway aktif (Midtrans / iPaymu / simulasi)
 *  - paymentReturn()  : pembeli kembali dari halaman bayar iPaymu
 *  - notify()         : webhook iPaymu (X-Signature)
 *  - midtransFinish() : pembeli kembali dari halaman bayar Midtrans
 *  - midtransNotify() : webhook Midtrans (signature_key SHA-512)
 */
class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly IpaymuService $ipaymu,
        private readonly MidtransService $midtrans,
    ) {}

    /**
     * GET checkout/pembayaran/{order} — arahkan pembeli ke gateway aktif.
     */
    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== Order::PENDING_PAYMENT) {
            return redirect()->route('account.orders.show', $order)
                ->with('error', 'Pesanan ini tidak lagi menunggu pembayaran.');
        }

        return match ($this->gateway->active()) {
            PaymentGateway::MIDTRANS => $this->payWithMidtrans($order),
            PaymentGateway::IPAYMU => $this->payWithIpaymu($order),
            default => redirect()->route('checkout.success', $order)
                ->with('error', 'Gateway pembayaran belum aktif. Selesaikan lewat instruksi Virtual Account di halaman ini, atau isi kredensial Midtrans/iPaymu pada .env.'),
        };
    }

    /**
     * Midtrans Snap: satu halaman bayar untuk QRIS, GoPay, ShopeePay,
     * virtual account, gerai retail, dan kartu.
     */
    private function payWithMidtrans(Order $order): RedirectResponse
    {
        $result = $this->midtrans->createTransaction(
            $order,
            route('checkout.midtrans.finish', $order),
            route('checkout.payment', $order),
            route('checkout.payment', $order),
        );

        if ($result === null) {
            return redirect()->route('checkout.success', $order)
                ->with('error', 'Gagal membuat sesi pembayaran Midtrans. Periksa kunci API dan koneksi, lalu coba lagi.');
        }

        $order->forceFill([
            'midtrans_order_id' => $result['order_id'],
            'midtrans_token' => $result['token'],
            'midtrans_redirect_url' => $result['redirect_url'],
        ])->save();

        return redirect()->away($result['redirect_url']);
    }

    /**
     * iPaymu hosted checkout.
     */
    private function payWithIpaymu(Order $order): RedirectResponse
    {
        $result = $this->ipaymu->createPayment(
            $order,
            route('checkout.payment.return', $order),
            route('checkout.success', $order),
            route('ipaymu.notify'),
        );

        if (! ($result['url'] ?? null)) {
            return redirect()->route('checkout.success', $order)
                ->with('error', 'Gagal membuat sesi pembayaran iPaymu. Silakan coba lagi beberapa saat lagi.');
        }

        $order->forceFill([
            'ipaymu_session_id' => $result['session_id'] ?? null,
            'ipaymu_transaction_id' => $result['transaction_id'] ?? null,
            'ipaymu_payment_url' => $result['url'],
        ])->save();

        return redirect()->away($result['url']);
    }

    /**
     * GET checkout/pembayaran/kembali/{order} — pembeli kembali dari
     * halaman bayar iPaymu. Karena localhost tak menerima webhook, status
     * dicek ulang ke API iPaymu di titik ini (best effort).
     */
    public function paymentReturn(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status === Order::PENDING_PAYMENT) {
            // POST /payment tidak mengembalikan TransactionId, sehingga kolom
            // itu sering null. API /transaction menerima SessionId sebagai
            // pengganti, jadi status tetap bisa dicek ulang saat pembeli kembali
            // dari halaman bayar — alur pembayaran selesai walau webhook belum
            // pernah sampai.
            $data = $this->ipaymu->checkTransaction(
                $order->ipaymu_transaction_id ?: $order->ipaymu_session_id
            );

            if (is_array($data) && $this->ipaymu->isPaidResponse($data)) {
                $this->markPaid($order, [
                    'payment_no' => $data['PaymentNo'] ?? $data['PaymentCode'] ?? null,
                    'via' => $data['TypeDesc'] ?? null,
                    'channel' => $data['TypeDesc'] ?? null,
                    'trx_id' => $data['TransactionId'] ?? null,
                    'reference_id' => $data['ReferenceId'] ?? $order->order_number,
                ], 'Dikonfirmasi ulang lewat pengecekan status iPaymu.');
            } elseif (is_array($data)) {
                $statusDesc = (string) ($data['StatusDesc'] ?? 'pending');

                Log::info('iPaymu return: pesanan '.$order->order_number.' masih berstatus "'.$statusDesc.'".');

                return redirect()->route('checkout.success', $order)
                    ->with('status', 'Pembayaran belum terkonfirmasi. Selesaikan pembayaran, lalu periksa kembali status pesanan Anda.');
            }
        }

        if ($order->status === Order::PENDING_PAYMENT) {
            return redirect()->route('checkout.success', $order)
                ->with('status', 'Kembali ke halaman pesanan. Status pembayaran akan diperbarui otomatis setelah iPaymu mengirim notifikasi.');
        }

        return redirect()->route('account.orders.show', $order)
            ->with('status', 'Terima kasih! Pembayaran Anda sudah kami terima.');
    }

    /**
     * POST checkout/ipaymu/notify — callback resmi iPaymu.
     * Selalu membalas 200 bila signature valid agar iPaymu berhenti retry;
     * status order hanya berubah lewat pintu state machine Order.
     */
    public function notify(Request $request): Response
    {
        $payload = $request->except(['signature']);
        $signature = $request->header('X-Signature');

        if (! $this->ipaymu->enabled() || ! $this->ipaymu->verifyCallback($payload, $signature)) {
            Log::warning('iPaymu callback ditolak: signature tidak valid.', [
                'reference_id' => $payload['reference_id'] ?? null,
                'ip' => $request->ip(),
                'method' => $request->method(),
            ]);

            // GET tanpa signature valid = probe dari browser atau pengujian
            // "Tes Notify". Dibalas 200 supaya tidak muncul halaman error
            // Method Not Allowed, tetapi TIDAK memproses pembayaran.
            if ($request->isMethod('GET')) {
                return response('OK', 200);
            }

            return response('Invalid Signature', 400);
        }

        $referenceId = (string) ($payload['reference_id'] ?? $payload['referenceId'] ?? '');
        $order = Order::where('order_number', $referenceId)->first();

        if (! $order) {
            // Pesanan tidak dikenal: tetap 200 agar retry iPaymu berhenti.
            Log::warning('iPaymu callback: pesanan tidak ditemukan.', ['reference_id' => $referenceId]);

            return response('OK', 200);
        }

        // iPaymu dapat menambahkan biaya perlindungan pembeli (escrow 1,8%) di atas
        // total pesanan, sehingga kelebihan nominal adalah hal normal. Yang diawasi
        // hanya kekurangan bayar.
        $amount = (float) ($payload['amount'] ?? 0);

        if ($amount > 0 && $amount < (float) $order->total - 0.01) {
            Log::warning('iPaymu callback: nominal lebih kecil dari total pesanan.', [
                'order' => $order->order_number,
                'ipaymu' => $amount,
                'order_total' => (float) $order->total,
            ]);
        }

        if ($this->ipaymu->isPaid($payload)) {
            $this->markPaid($order, $payload);
        } else {
            $statusCode = (int) ($payload['status_code'] ?? 0);

            if ($statusCode === -2) {
                Log::info('iPaymu callback: sesi pembayaran pesanan '.$order->order_number.' kedaluwarsa.', [
                    'reference_id' => $referenceId,
                ]);
            } else {
                Log::info('iPaymu callback: pesanan '.$order->order_number.' masih menunggu pembayaran.', [
                    'reference_id' => $referenceId,
                    'status' => $payload['status'] ?? null,
                ]);
            }
        }

        return response('OK', 200);
    }

    /**
     * GET checkout/midtrans/selesai/{order} — pembeli kembali dari halaman
     * bayar Midtrans. Status dipastikan ulang lewat API Midtrans supaya
     * pesanan tetap benar walau Notification URL belum dipasang.
     */
    public function midtransFinish(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status === Order::PENDING_PAYMENT && filled($order->midtrans_order_id)) {
            $data = $this->midtrans->transactionStatus((string) $order->midtrans_order_id);

            if (is_array($data) && $this->midtrans->isPaid($data)) {
                $channel = $this->midtrans->channelLabel($data['payment_type'] ?? null);

                $this->markPaid($order, [
                    'payment_no' => $this->midtrans->virtualAccountNumber($data),
                    'via' => $channel,
                    'channel' => $channel,
                    'reference_id' => $order->midtrans_order_id,
                ], 'Dikonfirmasi ulang lewat pengecekan status Midtrans.', 'Midtrans');
            }
        }

        if ($order->status === Order::PENDING_PAYMENT) {
            return redirect()->route('checkout.success', $order)
                ->with('status', 'Pembayaran belum terkonfirmasi. Jika Anda sudah membayar, status akan diperbarui otomatis setelah Midtrans mengirim notifikasi.');
        }

        return redirect()->route('account.orders.show', $order)
            ->with('status', 'Terima kasih! Pembayaran Anda sudah kami terima.');
    }

    /**
     * POST checkout/midtrans/notify — webhook Midtrans.
     */
    public function midtransNotify(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->midtrans->enabled() || ! $this->midtrans->verifySignature($payload)) {
            Log::warning('Midtrans callback ditolak: signature tidak valid.', [
                'order_id' => $payload['order_id'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        $orderId = (string) ($payload['order_id'] ?? '');

        $order = Order::query()
            ->where('midtrans_order_id', $orderId)
            ->orWhere('order_number', $orderId)
            ->first();

        if (! $order) {
            Log::warning('Midtrans callback: pesanan tidak ditemukan.', ['order_id' => $orderId]);

            // 200 supaya Midtrans berhenti mengulang callback untuk pesanan asing.
            return response()->json(['status' => 'OK']);
        }

        $gross = (float) ($payload['gross_amount'] ?? 0);

        if (abs($gross - (float) $order->total) > 0.01) {
            Log::warning('Midtrans callback: nominal tidak sama dengan total pesanan.', [
                'order' => $order->order_number,
                'midtrans' => $gross,
                'order_total' => (float) $order->total,
            ]);

            return response()->json(['status' => 'OK']);
        }

        if ($this->midtrans->isPaid($payload)) {
            $channel = $this->midtrans->channelLabel($payload['payment_type'] ?? null);

            $this->markPaid($order, [
                'payment_no' => $this->midtrans->virtualAccountNumber($payload),
                'via' => $channel,
                'channel' => $channel,
                'reference_id' => $orderId,
            ], null, 'Midtrans');
        } else {
            Log::info('Midtrans callback: pesanan '.$order->order_number.' belum lunas.', [
                'order_id' => $orderId,
                'transaction_status' => $payload['transaction_status'] ?? null,
                'fraud_status' => $payload['fraud_status'] ?? null,
            ]);
        }

        return response()->json(['status' => 'OK']);
    }

    /**
     * Tandai pesanan lunas. Idempoten: pesanan yang sudah tidak berstatus
     * pending_payment tidak disentuh, sehingga dobel callback aman.
     */
    private function markPaid(Order $order, array $payload, ?string $extraNote = null, string $gateway = 'iPaymu'): bool
    {
        if ($order->status !== Order::PENDING_PAYMENT) {
            return false;
        }

        $channel = $payload['channel'] ?? null;
        $note = trim(
            'Pembayaran diterima melalui '.$gateway.($channel ? ' ('.$channel.')' : '').
            (($payload['reference_id'] ?? null) ? ' — ref '.$payload['reference_id'] : '').
            ($extraNote ? ' '.$extraNote : '')
        );

        if (! $order->transitionTo(Order::WAITING_CONFIRMATION, $note, 'system')) {
            return false;
        }

        $updates = [];

        if (! empty($payload['payment_no'])) {
            $updates['va_number'] = substr((string) $payload['payment_no'], 0, 30);
        }

        // TrxID asli iPaymu dicatat supaya pengecekan status lanjutan
        // (POST /transaction) bisa dilakukan di lain waktu.
        if (! empty($payload['trx_id'])) {
            $updates['ipaymu_transaction_id'] = substr((string) $payload['trx_id'], 0, 64);
        }

        // Kanal pembayaran yang benar-benar dipakai pembeli (mis. QRIS) dicatat
        // agar data pesanan tidak lagi menampilkan pilihan awal yang belum tentu dipakai.
        $via = strtoupper(trim((string) ($payload['via'] ?? $payload['channel'] ?? '')));

        if ($via !== '') {
            $updates['payment_method'] = substr($via, 0, 50);
        }

        $realChannel = strtoupper(trim((string) ($payload['channel'] ?? '')));

        if ($realChannel !== '') {
            $updates['payment_channel'] = substr($realChannel, 0, 50);
        }

        if ($updates !== []) {
            $order->forceFill($updates)->save();
        }

        Log::info($gateway.': pesanan '.$order->order_number.' ditandai lunas.');
        $order->refresh();

        return true;
    }
}
