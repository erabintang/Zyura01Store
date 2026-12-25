<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id', 'product_id', 'reseller_product_id', 'price_option_id',
        'product_name', 'product_image',
        'base_price_snapshot', 'sell_price_snapshot', 'quantity', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'base_price_snapshot' => 'decimal:2',
            'sell_price_snapshot' => 'decimal:2',
            'subtotal'            => 'decimal:2',
        ];
    }

    public function order(): BelongsTo           { return $this->belongsTo(Order::class); }
    public function product(): BelongsTo         { return $this->belongsTo(Product::class); }
    public function resellerProduct(): BelongsTo { return $this->belongsTo(ResellerProduct::class); }
    public function priceOption(): BelongsTo     { return $this->belongsTo(PriceOption::class); }
    public function review(): HasOne             { return $this->hasOne(Review::class); }

    public function commission(): float
    {
        return max(0, (float) $this->sell_price_snapshot - (float) $this->base_price_snapshot) * $this->quantity;
    }
}
