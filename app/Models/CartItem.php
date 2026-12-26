<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id', 'product_id', 'reseller_product_id', 'price_option_id', 'quantity', 'price_at_add',
    ];

    protected function casts(): array
    {
        return ['price_at_add' => 'decimal:2'];
    }

    public function cart(): BelongsTo            { return $this->belongsTo(Cart::class); }
    public function product(): BelongsTo         { return $this->belongsTo(Product::class); }
    public function resellerProduct(): BelongsTo { return $this->belongsTo(ResellerProduct::class); }
    public function priceOption(): BelongsTo     { return $this->belongsTo(PriceOption::class); }

    public function subtotal(): float
    {
        return (float) $this->price_at_add * $this->quantity;
    }

    /** Harga jual etalase saat ini (bisa berbeda dari harga saat masuk keranjang). */
    public function currentPrice(): float
    {
        return $this->resellerProduct
            ? (float) $this->resellerProduct->sellPrice()
            : (float) $this->price_at_add;
    }

    public function hasPriceChanged(): bool
    {
        return round($this->currentPrice(), 2) !== round((float) $this->price_at_add, 2);
    }

    public function currentSubtotal(): float
    {
        return $this->currentPrice() * $this->quantity;
    }

    public function bakul(): ?User
    {
        return $this->resellerProduct?->partnership?->bakulUser;
    }
}
