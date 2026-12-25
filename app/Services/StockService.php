<?php

namespace App\Services;

use App\Models\Distribution;
use App\Models\Partnership;
use App\Models\PriceOption;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Mitra menambah stok produk sumber.
     */
    public function addMitraStock(Product $product, int $qty, ?string $notes = null, ?int $actorId = null): void
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah stok harus positif.');
        }

        DB::transaction(function () use ($product, $qty, $notes, $actorId): void {
            $product->increment('stock_mitra', $qty);

            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'in_mitra',
                'quantity' => $qty,
                'actor_type' => 'mitra',
                'actor_id' => $actorId,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Mitra mendistribusikan (menyerahkan) produk ke Bakul.
     * Stok Mitra berkurang, stok Bakul bertambah.
     */
    public function distribute(Partnership $partnership, Product $product, PriceOption $priceOption, int $qty, ?string $notes = null): Distribution
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah distribusi harus positif.');
        }

        // Lock dan validasi stok HARUS di dalam transaksi: lockForUpdate di luar
        // transaksi langsung dilepas, sehingga dua distribusi bersamaan bisa
        // sama-sama lolos validasi dan membuat stok Mitra minus.
        return DB::transaction(function () use ($partnership, $product, $priceOption, $qty, $notes): Distribution {
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->stock_mitra < $qty) {
                throw new \DomainException("Stok Mitra tidak mencukupi. Tersedia: {$product->stock_mitra}, diminta: {$qty}.");
            }

            // Kurangi stok Mitra
            $product->decrement('stock_mitra', $qty);

            // Buat catatan distribusi
            $dist = Distribution::create([
                'partnership_id' => $partnership->id,
                'product_id' => $product->id,
                'price_option_id' => $priceOption->id,
                'quantity' => $qty,
                'base_price_snapshot' => $product->base_price,
                'sell_price_snapshot' => $priceOption->sell_price,
                'notes' => $notes,
                'status' => 'confirmed',
            ]);

            // Tambah/update stok Bakul
            $rp = ResellerProduct::firstOrCreate(
                ['partnership_id' => $partnership->id, 'product_id' => $product->id],
                ['price_option_id' => $priceOption->id, 'stock_available' => 0, 'stock_total' => 0]
            );

            $rp->increment('stock_available', $qty);
            $rp->increment('stock_total', $qty);

            // Catat mutasi
            StockMovement::create([
                'product_id' => $product->id,
                'partnership_id' => $partnership->id,
                'distribution_id' => $dist->id,
                'type' => 'out_distribution',
                'quantity' => -$qty,
                'actor_type' => 'mitra',
                'actor_id' => $partnership->umkmProfile->user_id,
            ]);

            return $dist;
        });
    }

    /**
     * Kurangi stok Bakul saat terjadi penjualan (dipanggil dari OrderService).
     */
    public function deductBakulStock(ResellerProduct $rp, int $qty, int $orderId): void
    {
        // Lock row
        $rp = ResellerProduct::lockForUpdate()->findOrFail($rp->id);

        if ($rp->stock_available < $qty) {
            throw new \DomainException("Stok Bakul tidak mencukupi. Tersedia: {$rp->stock_available}.");
        }

        $rp->decrement('stock_available', $qty);
        $rp->increment('stock_sold', $qty);

        StockMovement::create([
            'product_id' => $rp->product_id,
            'partnership_id' => $rp->partnership_id,
            'order_id' => $orderId,
            'type' => 'out_sale',
            'quantity' => -$qty,
            'actor_type' => 'system',
        ]);
    }

    /**
     * Kembalikan stok Bakul jika pesanan dibatalkan.
     */
    public function restoreBakulStock(ResellerProduct $rp, int $qty, int $orderId): void
    {
        $rp->increment('stock_available', $qty);
        $rp->decrement('stock_sold', $qty);

        StockMovement::create([
            'product_id' => $rp->product_id,
            'partnership_id' => $rp->partnership_id,
            'order_id' => $orderId,
            'type' => 'adjustment',
            'quantity' => $qty,
            'actor_type' => 'system',
            'notes' => 'Stok dikembalikan karena pesanan dibatalkan.',
        ]);
    }
}
