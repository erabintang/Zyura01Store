<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id', 'type', 'title', 'body', 'data', 'link', 'is_read', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data'     => 'array',
            'is_read'  => 'boolean',
            'read_at'  => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function markAsRead(): void
    {
        if (! $this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }

    public function iconClass(): string
    {
        return match ($this->type) {
            'order_status'    => 'fa-box',
            'payment'         => 'fa-credit-card',
            'partnership'     => 'fa-handshake',
            'shipping'        => 'fa-truck',
            'profile'         => 'fa-user',
            'settlement'      => 'fa-money-bill-wave',
            default           => 'fa-bell',
        };
    }
}
