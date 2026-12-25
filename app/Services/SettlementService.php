<?php

namespace App\Services;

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
        private readonly NotificationService $notifications
    ) {}

    /**
     * Buat atau update tagihan setoran setelah pesanan selesai.
     */
    public function createFromOrder(Order $order): Settlement
    {
        $partnership = Partnership::where('bakul_user_id', $order->bakul_user_id)
            ->where('umkm_profile_id', $order->umkm_profile_id)
            ->where('status', 'active')
            ->first();

        if (!$partnership) {
            throw new \DomainException('Kemitraan aktif tidak ditemukan untuk pesanan ini.');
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

            // Cek apakah settlement sudah ada (open/partial) untuk partnership ini
            $settlement = Settlement::where('partnership_id', $partnership->id)
                ->whereIn('status', ['open', 'partial'])
                ->first();

            if (!$settlement) {
                $settlement = Settlement::create([
                    'partnership_id'     => $partnership->id,
                    'bakul_user_id'      => $order->bakul_user_id,
                    'umkm_profile_id'    => $order->umkm_profile_id,
                    'settlement_number'  => Settlement::generateNumber(),
                    'total_sales'        => $totalSales,
                    'total_commission'   => $totalCommission,
                    'amount_due'         => $amountDue,
                    'amount_paid'        => 0,
                    'platform_fee_total' => $platformFeeTotal,
                    'status'             => 'open',
                    'due_date'           => now()->addDays(7),
                ]);
            } else {
                $settlement->increment('total_sales', $totalSales);
                $settlement->increment('total_commission', $totalCommission);
                $settlement->increment('amount_due', $amountDue);
                $settlement->increment('platform_fee_total', $platformFeeTotal);
            }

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
     * Bakul mengajukan bukti pembayaran setoran.
     */
    public function submitPayment(Settlement $settlement, User $bakul, float $amount, ?UploadedFile $proof, ?string $method, ?string $notes): SettlementPayment
    {
        if ($settlement->bakul_user_id !== $bakul->id) {
            throw new \DomainException('Anda tidak berhak membayar setoran ini.');
        }

        $proofPath = null;
        if ($proof) {
            $proofPath = $proof->store("settlement_proofs/{$settlement->settlement_number}", 'public');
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
