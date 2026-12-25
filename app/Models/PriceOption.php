<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceOption extends Model
{
    protected $fillable = [
        'product_id', 'label', 'sell_price', 'margin_percent', 'is_active', 'valid_until',
    ];

    protected function casts(): array
    {
        return [
            'sell_price'     => 'decimal:2',
            'is_active'      => 'boolean',
            'valid_until'    => 'date',
        ];
    }

    public function product(): BelongsTo         { return $this->belongsTo(Product::class); }
    public function resellerProducts(): HasMany  { return $this->hasMany(ResellerProduct::class); }

    public function isValid(): bool
    {
        return $this->is_active && ($this->valid_until === null || $this->valid_until->isFuture());
    }
}
