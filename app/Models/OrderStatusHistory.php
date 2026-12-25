<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $fillable = ['order_id', 'status', 'note', 'actor_type', 'actor_id'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function statusLabel(): string
    {
        return Order::LABELS[$this->status] ?? $this->status;
    }
}
