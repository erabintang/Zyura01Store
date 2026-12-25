<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id', 'partnership_id', 'order_id', 'distribution_id',
        'type', 'quantity', 'actor_type', 'actor_id', 'notes',
    ];

    public function product(): BelongsTo      { return $this->belongsTo(Product::class); }
    public function partnership(): BelongsTo  { return $this->belongsTo(Partnership::class); }
    public function order(): BelongsTo        { return $this->belongsTo(Order::class); }
    public function distribution(): BelongsTo { return $this->belongsTo(Distribution::class); }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'in_mitra'         => 'Stok Masuk (Mitra)',
            'out_distribution' => 'Distribusi ke Bakul',
            'in_return'        => 'Retur dari Bakul',
            'out_sale'         => 'Terjual',
            'adjustment'       => 'Penyesuaian',
            default            => $this->type,
        };
    }
}
