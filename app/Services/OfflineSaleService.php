<?php

namespace App\Services;

use App\Models\OfflineSale;
use App\Models\ResellerProduct;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penjualan di luar website (WhatsApp / tunai).
 * Stok Bakul berkurang dan kewajiban harga dasar ke Mitra masuk ke setoran.
 */
class OfflineSaleService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly SettlementService $settlements,
    ) {}

    public function record(
        User $bakul,
        ResellerProduct $rp,
        int $quantity,
        float $sellPrice,
        ?string $channel = 'whatsapp',
        ?string $buyerName = null,
        ?string $notes = null,
        ?string $soldAt = null,
    ): OfflineSale {
        $rp->loadMissing(['partnership.umkmProfile', 'product']);

        if (! $rp->partnership || (int) $rp->partnership->bakul_user_id !== (int) $bakul->id) {
            throw new \DomainException('Produk ini bukan milik etalase kamu.');
        }

        if (! $rp->partnership->isActive()) {
            throw new \DomainException('Kemitraan tidak aktif. Penjualan tidak bisa dicatat.');
        }

        if ($quantity < 1) {
            throw new \DomainException('Jumlah penjualan minimal 1.');
        }

        if ($sellPrice < $rp->basePriceSnapshot()) {
            throw new \DomainException('Harga jual tidak boleh di bawah harga dasar Mitra (' . rupiah($rp->basePriceSnapshot()) . ').');
        }

        $channel = in_array($channel, ['whatsapp', 'tunai', 'lainnya'], true) ? $channel : 'whatsapp';

        return DB::transaction(function () use ($bakul, $rp, $quantity, $sellPrice, $channel, $buyerName, $notes, $soldAt): OfflineSale {
            $fresh = ResellerProduct::lockForUpdate()->findOrFail($rp->id);

            if ((int) $fresh->stock_available < $quantity) {
                throw new \DomainException('Stok etalase tidak mencukupi. Tersedia: ' . $fresh->stock_available . '.');
            }

            $basePrice = $fresh->basePriceSnapshot();
            $totalSale = round($sellPrice * $quantity, 2);
            $totalBase = round($basePrice * $quantity, 2);

            // Stok berkurang tepat satu kali lewat service stok yang sama dengan pesanan website.
            $this->stock->deductBakulStock($fresh, $quantity, null, 'Penjualan luar website (' . $channel . ').');

            $sale = OfflineSale::create([
                'bakul_user_id'       => $bakul->id,
                'partnership_id'      => $fresh->partnership_id,
                'umkm_profile_id'     => $fresh->partnership->umkm_profile_id,
                'product_id'          => $fresh->product_id,
                'reseller_product_id' => $fresh->id,
                'quantity'            => $quantity,
                'sell_price'          => $sellPrice,
                'base_price'          => $basePrice,
                'total_sale'          => $totalSale,
                'total_base'          => $totalBase,
                'channel'             => $channel,
                'buyer_name'          => $buyerName !== null && trim($buyerName) !== '' ? trim($buyerName) : null,
                'notes'               => $notes,
                'sold_at'             => $soldAt ? Carbon::parse($soldAt) : now(),
            ]);

            $this->settlements->addOfflineSale($sale);

            return $sale;
        });
    }
}
