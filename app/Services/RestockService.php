<?php

namespace App\Services;

use App\Models\Partnership;
use App\Models\PriceOption;
use App\Models\Product;
use App\Models\RestockPayment;
use App\Models\RestockRequest;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Alur restock model titip jual (konsinyasi):
 * Bakul meminta barang → Mitra menyetujui → stok langsung dikirim ke etalase
 * Bakul tanpa pembayaran di muka → Bakul menyetor harga dasar hanya untuk
 * barang yang terjual lewat menu Setoran.
 */
class RestockService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly NotificationService $notifications,
        private readonly ProofStorageService $proofs,
    ) {}

    public function request(
        Partnership $partnership,
        Product $product,
        ?PriceOption $priceOption,
        int $quantity,
        ?string $notes,
        User $bakul,
    ): RestockRequest {
        if ($partnership->bakul_user_id !== $bakul->id) {
            throw new \DomainException('Kemitraan ini bukan milik akun kamu.');
        }

        if (! $partnership->isActive()) {
            throw new \DomainException('Kemitraan belum aktif, belum bisa meminta stok.');
        }

        if ($product->umkm_profile_id !== $partnership->umkm_profile_id) {
            throw new \DomainException('Produk ini bukan milik Mitra pada kemitraan tersebut.');
        }

        if ($priceOption && $priceOption->product_id !== $product->id) {
            throw new \DomainException('Opsi harga tidak sesuai dengan produk.');
        }

        if ($quantity < 1) {
            throw new \DomainException('Jumlah permintaan minimal 1.');
        }

        $duplicate = RestockRequest::where('partnership_id', $partnership->id)
            ->where('product_id', $product->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($duplicate) {
            throw new \DomainException('Masih ada permintaan restock produk ini yang belum selesai.');
        }

        $request = RestockRequest::create([
            'partnership_id'  => $partnership->id,
            'product_id'      => $product->id,
            'price_option_id' => $priceOption?->id ?? $product->activePriceOptions()->first()?->id,
            'quantity'        => $quantity,
            'notes'           => $notes,
            'status'          => 'pending',
            'requested_by'    => $bakul->id,
        ]);

        $this->notifications->restockRequested($request->fresh());

        return $request;
    }

    /**
     * Mitra menyetujui permintaan. Stok BELUM dikirim; Mitra menerbitkan
     * tagihan sebesar harga dasar × jumlah yang harus dibayar Bakul.
     */
    public function approve(RestockRequest $request, User $mitra): void
    {
        $partnership = $request->partnership;

        if ($partnership?->umkmProfile?->user_id !== $mitra->id) {
            throw new \DomainException('Permintaan ini bukan untuk Mitra kamu.');
        }

        if (! $request->isPending()) {
            throw new \DomainException('Permintaan ini sudah diproses.');
        }

        if (! $partnership->isActive()) {
            throw new \DomainException('Kemitraan tidak aktif.');
        }

        $option = $request->priceOption ?? $request->product->activePriceOptions()->first();

        if (! $option) {
            throw new \DomainException('Produk belum punya opsi harga aktif. Buat opsi harga dulu.');
        }

        // Titip jual: persetujuan Mitra langsung mengirim stok ke etalase Bakul.
        DB::transaction(function () use ($request, $mitra, $partnership, $option): void {
            $fresh = RestockRequest::lockForUpdate()->findOrFail($request->id);

            if (! $fresh->isPending()) {
                throw new \DomainException('Permintaan ini sudah diproses.');
            }

            $distribution = $this->stock->distribute(
                $partnership,
                $fresh->product,
                $option,
                $fresh->quantity,
                'Restock #' . $fresh->id . ' — titip jual (tanpa pembayaran di muka)'
            );

            $fresh->update([
                'status'          => 'approved',
                'price_option_id' => $option->id,
                'decided_by'      => $mitra->id,
                'decided_at'      => now(),
                'distribution_id' => $distribution->id,
            ]);
        });

        $this->notifications->restockApproved($request->fresh());
    }

    /**
     * Bakul membayar tagihan restock ke Mitra.
     */
    /**
     * Model titip jual tidak memakai pembayaran restock di muka.
     * Penjualan barang yang sudah dikirim dibayar lewat setoran.
     */
    public function pay(
        RestockRequest $request,
        User $bakul,
        ?UploadedFile $proof,
        ?string $method,
        ?string $notes,
    ): RestockPayment {
        if ($request->requested_by !== $bakul->id) {
            throw new \DomainException('Permintaan ini bukan milikmu.');
        }

        throw new \DomainException('Model titip jual: restock tidak dibayar di muka. Stok dikirim setelah Mitra menyetujui; harga dasar barang yang terjual disetor lewat menu Setoran.');
    }

    /**
     * Mitra memverifikasi pembayaran restock lalu stok dikirim ke Bakul.
     */
    public function verifyPayment(RestockPayment $payment, User $mitra): void
    {
        $request = $payment->restockRequest;
        $partnership = $request?->partnership;

        if ($partnership?->umkmProfile?->user_id !== $mitra->id) {
            throw new \DomainException('Pembayaran ini bukan untuk Mitra kamu.');
        }

        if (! $payment->isPending()) {
            throw new \DomainException('Pembayaran ini sudah diproses.');
        }

        DB::transaction(function () use ($payment, $mitra, $request, $partnership): void {
            $payment->update([
                'status'      => 'verified',
                'verified_at' => now(),
                'verified_by' => $mitra->id,
            ]);

            // Hanya untuk data lama sebelum model titip jual: kirim stok bila belum dikirim.
            if ($request && $request->distribution_id === null) {
                $option = $request->priceOption ?? $request->product->activePriceOptions()->first();

                if (! $option) {
                    throw new \DomainException('Produk belum punya opsi harga aktif.');
                }

                $distribution = $this->stock->distribute(
                    $partnership,
                    $request->product,
                    $option,
                    $request->quantity,
                    'Restock #' . $request->id . ' — pembayaran terverifikasi'
                );

                $request->update(['distribution_id' => $distribution->id]);
            }
        });

        $this->notifications->restockPaymentVerified($payment->fresh());
    }

    public function rejectPayment(RestockPayment $payment, User $mitra, string $reason = ''): void
    {
        $request = $payment->restockRequest;

        if ($request?->partnership?->umkmProfile?->user_id !== $mitra->id) {
            throw new \DomainException('Pembayaran ini bukan untuk Mitra kamu.');
        }

        if (! $payment->isPending()) {
            throw new \DomainException('Pembayaran ini sudah diproses.');
        }

        $payment->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason !== '' ? $reason : 'Bukti pembayaran tidak sesuai.',
            'verified_at'      => now(),
            'verified_by'      => $mitra->id,
        ]);

        $this->notifications->restockPaymentRejected($payment->fresh());
    }

    public function reject(RestockRequest $request, User $mitra, string $reason = ''): void
    {
        if ($request->partnership?->umkmProfile?->user_id !== $mitra->id) {
            throw new \DomainException('Permintaan ini bukan untuk Mitra kamu.');
        }

        if (! $request->isPending()) {
            throw new \DomainException('Permintaan ini sudah diproses.');
        }

        $request->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason !== '' ? $reason : 'Stok Mitra sedang tidak tersedia.',
            'decided_by'       => $mitra->id,
            'decided_at'       => now(),
        ]);

        $this->notifications->restockRejected($request->fresh());
    }

    public function cancel(RestockRequest $request, User $bakul): void
    {
        if ($request->requested_by !== $bakul->id) {
            throw new \DomainException('Permintaan ini bukan milikmu.');
        }

        if (! $request->isPending()) {
            throw new \DomainException('Hanya permintaan yang masih menunggu bisa dibatalkan.');
        }

        $request->update(['status' => 'cancelled']);
    }

    /** Sisa kewajiban setoran Bakul ke Mitra pada satu kemitraan. */
    public function outstandingDue(Partnership $partnership): float
    {
        $row = Settlement::where('partnership_id', $partnership->id)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->selectRaw('COALESCE(SUM(amount_due - amount_paid), 0) as due')
            ->first();

        return (float) ($row->due ?? 0);
    }
}
