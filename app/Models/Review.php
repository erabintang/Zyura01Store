<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Review extends Model
{
    protected $fillable = [
        'order_id', 'order_item_id', 'product_id', 'user_id',
        'rating', 'comment', 'image', 'reply', 'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo     { return $this->belongsTo(Order::class); }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
    public function product(): BelongsTo   { return $this->belongsTo(Product::class); }
    public function user(): BelongsTo      { return $this->belongsTo(User::class); }

    public function imageUrl(): ?string
    {
        if (!$this->image) return null;
        return Storage::disk('public')->url($this->image);
    }
}
