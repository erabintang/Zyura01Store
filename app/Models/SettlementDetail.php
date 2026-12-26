<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementDetail extends Model
{
    protected $fillable = [
        'settlement_id', 'order_id', 'order_item_id', 'offline_sale_id',
        'sell_price', 'base_price', 'commission',
        'platform_fee', 'amount_to_mitra', 'quantity',
    ];

    protected function casts(): array
    {
        return [
            'sell_price'      => 'decimal:2',
            'base_price'      => 'decimal:2',
            'commission'      => 'decimal:2',
            'platform_fee'    => 'decimal:2',
            'amount_to_mitra' => 'decimal:2',
        ];
    }

    public function settlement(): BelongsTo  { return $this->belongsTo(Settlement::class); }
    public function order(): BelongsTo       { return $this->belongsTo(Order::class); }
    public function orderItem(): BelongsTo   { return $this->belongsTo(OrderItem::class); }
    public function offlineSale(): BelongsTo { return $this->belongsTo(OfflineSale::class); }
}
