<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResellerProduct extends Model
{
    protected $fillable = [
        'partnership_id', 'product_id', 'price_option_id',
        'stock_available', 'stock_sold', 'stock_total', 'is_listed',
    ];

    protected function casts(): array
    {
        return ['is_listed' => 'boolean'];
    }

    public function partnership(): BelongsTo  { return $this->belongsTo(Partnership::class); }
    public function product(): BelongsTo      { return $this->belongsTo(Product::class); }
    public function priceOption(): BelongsTo  { return $this->belongsTo(PriceOption::class); }
    public function orderItems(): HasMany     { return $this->hasMany(OrderItem::class); }

    public function hasStock(): bool          { return $this->stock_available > 0; }

    public function sellPrice(): float
    {
        return $this->priceOption
            ? (float) $this->priceOption->sell_price
            : (float) ($this->product?->base_price ?? 0);
    }

    /**
     * Harga dasar yang berlaku saat stok terakhir diserahkan Mitra ke Bakul.
     * Mengikuti snapshot distribusi, bukan harga dasar produk yang mungkin sudah berubah.
     */
    public function basePriceSnapshot(): float
    {
        $snapshot = Distribution::where('partnership_id', $this->partnership_id)
            ->where('product_id', $this->product_id)
            ->latest('id')
            ->value('base_price_snapshot');

        return $snapshot !== null
            ? (float) $snapshot
            : (float) ($this->product?->base_price ?? 0);
    }

    public function bakul()
    {
        return $this->partnership?->bakulUser;
    }
}
