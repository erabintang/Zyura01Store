<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Distribution extends Model
{
    protected $fillable = [
        'partnership_id', 'product_id', 'price_option_id',
        'quantity', 'base_price_snapshot', 'sell_price_snapshot', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return [
            'base_price_snapshot' => 'decimal:2',
            'sell_price_snapshot' => 'decimal:2',
        ];
    }

    public function partnership(): BelongsTo { return $this->belongsTo(Partnership::class); }
    public function product(): BelongsTo     { return $this->belongsTo(Product::class); }
    public function priceOption(): BelongsTo { return $this->belongsTo(PriceOption::class); }
}
