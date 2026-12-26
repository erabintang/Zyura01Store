<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentConfirmationService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly QrisService $qris,
        private readonly VirtualAccountService $va,
        private readonly SettingService $settings,
        private readonly ProofStorageService $proofs,
    ) {}

    /**
     * Pembeli mengirim konfirmasi pembayaran.
     * 
     * Mode pembayaran:
     * 1. Normal (QR/Bank): 2 bukti (produk + fee admin)
     * 2. Pickup (Ambil di tempat): 1 bukti (hanya fee admin, produk cash di tempat)
     *
     * @param  array{method:string, bank_account_id?:int, ewallet?:string, product_amount?:float, fee_amount?:float, sender_name?:string, sender_bank?:string, notes?:string}  $data
     */
    public function submit(
        Order $order, 
        array $data, 
        ?UploadedFile $productProof = null, 
        ?UploadedFile $feeProof = null,
        ?UploadedFile $legacyProof = null, 
        ?UploadedFile $legacyProof2 = null
    ): PaymentConfirmation {
        $this->guardDuplicate($order);

        $method = $data['method'];
        if (! array_key_exists($method, config('zyura.payment_methods'))) {
            throw new \DomainException('Metode pembayaran tidak dikenal.');
        }

        if ($order->status !== Order::PENDING_PAYMENT) {
            throw new \DomainException('Pesanan ini tidak berada pada tahap pembayaran.');
        }

        $isPickup = $order->is_pickup_at_store;

        // Validasi bukti sesuai mode
        if ($isPickup) {
            // Mode pickup: hanya butuh bukti fee admin
            if (! $feeProof && ! $legacyProof) {
                throw new \DomainException('Bukti pembayaran fee layanan wajib diunggah.');
            }
        } else {
            // Mode normal: butuh 2 bukti (produk + fee)
            if ((! $productProof || ! $feeProof) && (! $legacyProof || ! $legacyProof2)) {
                throw new \DomainException('Dua bukti pembayaran wajib diunggah: bukti produk dan bukti fee layanan.');
            }
        }

        [$destination, $accountNumber, $wallet, $vaNumber, $payload] = $this->resolveDestination($order, $method, $data);

        // Upload files
        $productProofPath = null;
        $feeProofPath = null;
        
        // Bukti bayar disimpan di disk privat; hanya pihak berhak yang dapat membukanya.
        if ($isPickup) {
            $feeProofPath = $this->proofs->store($feeProof ?? $legacyProof, "bukti-bayar/{$order->order_number}/fee");
        } else {
            $productProofPath = $this->proofs->store($productProof ?? $legacyProof, "bukti-bayar/{$order->order_number}/product");
            $feeProofPath = $this->proofs->store($feeProof ?? $legacyProof2, "bukti-bayar/{$order->order_number}/fee");
        }

        $confirmation = DB::transaction(function () use ($order, $method, $destination, $accountNumber, $wallet, $vaNumber, $payload, $data, $productProofPath, $feeProofPath, $isPickup): PaymentConfirmation {
            $payment = $order->payment ?? Payment::create([
                'order_id'   => $order->id,
                'amount'     => $order->total,
                'status'     => 'pending',
                'expires_at' => now()->addHours(24),
            ]);

            $productAmount = $isPickup ? 0 : ($order->subtotal + $order->shipping_cost);
            $feeAmount = $order->platform_fee;

            $confirmation = PaymentConfirmation::create([
                'payment_id'          => $payment->id,
                'order_id'            => $order->id,
                'payment_method'      => $method,
                'payment_destination' => $destination,
                'account_number'      => $accountNumber,
                'ewallet'             => $wallet,
                'va_number'           => $vaNumber,
                'qris_payload'        => $payload,
                'amount'              => (float) ($data['fee_amount'] ?? $data['amount'] ?? $feeAmount),
                'sender_name'         => $data['sender_name'] ?? null,
                'sender_bank'         => $data['sender_bank'] ?? null,
                'buyer_email'         => $order->buyer?->email,
                'product_proof_file'  => $productProofPath,
                'fee_proof_file'      => $feeProofPath,
                'proof_file'          => $productProofPath, // backward compat
                'proof_file_2'        => $feeProofPath,     // backward compat
                'is_pickup_payment'   => $isPickup,
                'buyer_statement'     => $data['buyer_statement'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'status'              => 'pending',
                'submitted_at'        => now(),
            ]);

            $payment->update([
                'method'         => $method,
                'payment_to'     => $destination,
                'account_number' => $accountNumber ?? $vaNumber,
            ]);

            if ($isPickup) {
                // Produk sudah dibayar cash, langsung mark as paid
                $order->update(['paid_at' => now()]);
            }

            $order->transitionTo(
                Order::WAITING_CONFIRMATION,
                $isPickup 
                    ? 'Pembeli upload bukti fee layanan (produk dibayar cash di tempat).'
                    : 'Pembeli mengirim bukti pembayaran produk dan fee layanan.',
                'pembeli',
                $order->user_id
            );

            return $confirmation;
        });

        $this->notifications->paymentSubmitted($confirmation);

        return $confirmation;
    }

    /**
     * Verifikasi satu klik → pesanan otomatis Diproses.
     */
    public function verify(PaymentConfirmation $confirmation, User $actor): void
    {
        if (! $confirmation->isPending()) {
            throw new \DomainException('Konfirmasi ini sudah diproses sebelumnya.');
        }

        $order = $confirmation->order;

        if (! $order || ! in_array($order->status, [Order::WAITING_CONFIRMATION, Order::PROCESSING], true)) {
            throw new \DomainException('Pesanan sudah dibatalkan atau tidak menunggu konfirmasi. Bukti tidak bisa diverifikasi.');
        }

        DB::transaction(function () use ($confirmation, $actor): void {
            $confirmation->update([
                'status'       => 'verified',
                'confirmed_by' => $actor->id,
                'verified_at'  => now(),
            ]);

            $confirmation->payment?->update([
                'status'       => 'confirmed',
                'confirmed_at' => now(),
            ]);

            $order = $confirmation->order;
            if ($order->status !== Order::PROCESSING) {
                $order->transitionTo(Order::PROCESSING, 'Pembayaran diverifikasi, pesanan diproses.', $actor->role, $actor->id);
            }
        });

        $this->notifications->paymentVerified($confirmation->fresh());
    }

    /**
     * Tolak bukti → pembeli bisa kirim ulang.
     */
    public function reject(PaymentConfirmation $confirmation, User $actor, string $reason): void
    {
        if (! $confirmation->isPending()) {
            throw new \DomainException('Konfirmasi ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($confirmation, $actor, $reason): void {
            $confirmation->update([
                'status'           => 'rejected',
                'confirmed_by'     => $actor->id,
                'rejection_reason' => $reason,
                'verified_at'      => now(),
            ]);

            $order = $confirmation->order;
            if ($order->status === Order::WAITING_CONFIRMATION) {
                $order->transitionTo(Order::PENDING_PAYMENT, 'Bukti pembayaran ditolak: ' . $reason, $actor->role, $actor->id);
            }
        });

        $this->notifications->paymentRejected($confirmation->fresh(), $reason);
    }

    private function guardDuplicate(Order $order): void
    {
        $exists = PaymentConfirmation::where('order_id', $order->id)
            ->whereIn('status', ['pending', 'verified'])
            ->exists();

        if ($exists) {
            throw new \DomainException('Konfirmasi pembayaran untuk pesanan ini sudah dikirim.');
        }
    }

    /**
     * @return array{0:string,1:?string,2:?string,3:?string,4:?string}
     */
    private function resolveDestination(Order $order, string $method, array $data): array
    {
        return match ($method) {
            'bank_transfer' => $this->bankDestination($order, $data),
            'qris'          => $this->qrisDestination($order),
            'ewallet'       => $this->ewalletDestination($order, $data),
        };
    }

    private function bankDestination(Order $order, array $data): array
    {
        $account = $order->bakulUser->bankAccounts()->find($data['bank_account_id'] ?? null);

        if (! $account) {
            throw new \DomainException('Rekening tujuan tidak ditemukan. Pilih rekening yang tersedia.');
        }

        return [$account->bank_name, $account->account_number, null, null, null];
    }

    private function qrisDestination(Order $order): array
    {
        $seller = $order->bakulUser?->bakulProfile;

        // Utamakan QRIS milik toko Bakul, lalu fallback ke QRIS platform.
        $payload = $this->qris->withAmount((float) $order->total, $seller?->qris_payload ?: null)
            ?? $this->qris->withAmount((float) $order->total);

        if (! $payload && ! $this->qris->isConfigured() && ! $seller?->qris_image) {
            throw new \DomainException('QRIS merchant belum diatur oleh toko. Pilih transfer bank atau e-wallet.');
        }

        $merchant = $seller?->store_name
            ?? $order->umkmProfile?->business_name
            ?? 'ZYURA01 Store';

        return ['QRIS ' . $merchant, null, null, null, $payload];
    }

    private function ewalletDestination(Order $order, array $data): array
    {
        $wallet = $data['ewallet'] ?? null;

        if (! $wallet || ! array_key_exists($wallet, config('zyura.ewallets'))) {
            throw new \DomainException('Pilih e-wallet tujuan terlebih dahulu.');
        }

        $phone = $this->settings->ewalletNumber()
            ?? $order->bakulUser?->phone
            ?? '';

        if (trim((string) $phone) === '') {
            throw new \DomainException('Nomor HP penerima e-wallet belum diatur toko.');
        }

        $vaNumber = $this->va->forWallet($wallet, (string) $phone);

        return [$wallet . ' (Virtual Account)', $vaNumber, $wallet, $vaNumber, null];
    }
}
