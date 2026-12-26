<?php

namespace App\Services;

use App\Models\OfflineSale;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\Settlement;
use App\Models\SettlementDetail;
use App\Models\SettlementPayment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SettlementService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly ProofStorageService $proofs,
    ) {}

    /**
     * Buat atau update tagihan setoran setelah pesanan selesai.
     */
    public function createFromOrder(Order $order): Settlement
    {
        // Kemitraan dicari tanpa syarat status: kewajiban setoran dari penjualan
        // yang sudah terjadi tetap harus tercatat walau kemitraan kemudian berakhir.
        $partnership = Partnership::where('bakul_user_id', $order->bakul_user_id)
            ->where('umkm_profile_id', $order->umkm_profile_id)
            ->orderByDesc('id')
            ->first();

        if (!$partnership) {
            throw new \DomainException('Kemitraan aktif tidak ditemukan untuk pesanan ini.');
        }

        $order->loadMissing('items.product');

        // Pengaman kedua: jangan pernah menagihkan barang Mitra lain ke Mitra pesanan ini.
        $mismatch = $order->items->contains(fn ($item) => $item->product && $item->product->umkm_profile_id !== $order->umkm_profile_id);

        if ($mismatch) {
            throw new \DomainException('Pesanan memuat produk dari Mitra lain. Setoran tidak dibuat.');
        }

        return DB::transaction(function () use ($order, $partnership): Settlement {
            // Hitung total dari order items
            $totalSales      = 0.0;
            $totalCommission = 0.0;
            $platformFeeTotal = 0.0;

            foreach ($order->items as $item) {
                $sellPrice   = (float) $item->sell_price_snapshot * $item->quantity;
                $basePrice   = (float) $item->base_price_snapshot * $item->quantity;
                $commission  = $sellPrice - $basePrice;
                $platFee     = round((float) $order->platform_fee / $order->items->count()); // distribusi rata

                $totalSales      += $sellPrice;
                $totalCommission += $commission;
                $platformFeeTotal += $platFee;
            }

            $amountDue = $totalSales - $totalCommission; // yang harus disetor (harga dasar total)

            $settlement = $this->openOrCreateSettlement(
                $partnership,
                (int) $order->bakul_user_id,
                (int) $order->umkm_profile_id,
                $totalSales,
                $totalCommission,
                $amountDue,
                $platformFeeTotal
            );

            // Detail per order item
            foreach ($order->items as $item) {
                $sellPrice  = (float) $item->sell_price_snapshot * $item->quantity;
                $basePrice  = (float) $item->base_price_snapshot * $item->quantity;
                $commission = $sellPrice - $basePrice;
                $platFee    = round((float) $order->platform_fee / $order->items->count());

                SettlementDetail::create([
                    'settlement_id'   => $settlement->id,
                    'order_id'        => $order->id,
                    'order_item_id'   => $item->id,
                    'sell_price'      => $sellPrice,
                    'base_price'      => $basePrice,
                    'commission'      => $commission,
                    'platform_fee'    => $platFee,
                    'amount_to_mitra' => $basePrice,
                    'quantity'        => $item->quantity,
                ]);
            }

            $this->notifications->settlementCreated($settlement);

            return $settlement;
        });
    }

    /**
     * Titip jual: kewajiban setoran dari penjualan luar website (harga dasar barang laku).
     */
    public function addOfflineSale(OfflineSale $sale): Settlement
    {
        $partnership = $sale->partnership()->first();

        if (! $partnership) {
            throw new \DomainException('Kemitraan untuk penjualan ini tidak ditemukan.');
        }

        return DB::transaction(function () use ($sale, $partnership): Settlement {
            $settlement = $this->openOrCreateSettlement(
                $partnership,
                (int) $sale->bakul_user_id,
                (int) $sale->umkm_profile_id,
                (float) $sale->total_sale,
                (float) $sale->total_sale - (float) $sale->total_base,
                (float) $sale->total_base,
                0.0
            );

            SettlementDetail::create([
                'settlement_id'   => $settlement->id,
                'order_id'        => null,
                'order_item_id'   => null,
                'offline_sale_id' => $sale->id,
                'sell_price'      => $sale->total_sale,
                'base_price'      => $sale->total_base,
                'commission'      => (float) $sale->total_sale - (float) $sale->total_base,
                'platform_fee'    => 0,
                'amount_to_mitra' => $sale->total_base,
                'quantity'        => $sale->quantity,
            ]);

            return $settlement;
        });
    }

    /** Ambil setoran terbuka milik kemitraan atau buat baru, lalu tambahkan nominal. */
    private function openOrCreateSettlement(
        Partnership $partnership,
        int $bakulUserId,
        int $umkmProfileId,
        float $totalSales,
        float $totalCommission,
        float $amountDue,
        float $platformFeeTotal,
    ): Settlement {
        $settlement = Settlement::where('partnership_id', $partnership->id)
            ->whereIn('status', ['open', 'partial'])
            ->first();

        if (! $settlement) {
            return Settlement::create([
                'partnership_id'     => $partnership->id,
                'bakul_user_id'      => $bakulUserId,
                'umkm_profile_id'    => $umkmProfileId,
                'settlement_number'  => Settlement::generateNumber(),
                'total_sales'        => $totalSales,
                'total_commission'   => $totalCommission,
                'amount_due'         => $amountDue,
                'amount_paid'        => 0,
                'platform_fee_total' => $platformFeeTotal,
                'status'             => 'open',
                'due_date'           => now()->addDays(7),
            ]);
        }

        $settlement->increment('total_sales', $totalSales);
        $settlement->increment('total_commission', $totalCommission);
        $settlement->increment('amount_due', $amountDue);
        $settlement->increment('platform_fee_total', $platformFeeTotal);

        return $settlement;
    }

    /**
     * Bakul mengajukan bukti pembayaran setoran.
     */
    public function submitPayment(Settlement $settlement, User $bakul, float $amount, ?UploadedFile $proof, ?string $method, ?string $notes): SettlementPayment
    {
        if ($settlement->bakul_user_id !== $bakul->id) {
            throw new \DomainException('Anda tidak berhak membayar setoran ini.');
        }

        $proofPath = null;
        if ($proof) {
            // Bukti setoran disimpan di disk privat dan hanya disajikan lewat rute berizin.
            $proofPath = $this->proofs->store($proof, "settlement_proofs/{$settlement->settlement_number}");
        }

        return SettlementPayment::create([
            'settlement_id'  => $settlement->id,
            'paid_by'        => $bakul->id,
            'amount'         => $amount,
            'payment_method' => $method,
            'proof_file'     => $proofPath,
            'notes'          => $notes,
            'status'         => 'pending',
        ]);
    }

    /**
     * Mitra verifikasi pembayaran setoran dari Bakul.
     */
    public function verifyPayment(SettlementPayment $payment, User $mitra): void
    {
        DB::transaction(function () use ($payment, $mitra): void {
            $payment->update([
                'status'      => 'verified',
                'verified_at' => now(),
                'verified_by' => $mitra->id,
            ]);

            $settlement = $payment->settlement;
            $settlement->increment('amount_paid', $payment->amount);

            // Update status settlement
            $remaining = $settlement->fresh()->remainingBalance();
            $settlement->update([
                'status' => $remaining <= 0 ? 'paid' : 'partial',
            ]);
        });
    }
}
