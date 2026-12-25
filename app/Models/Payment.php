<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'method', 'payment_to', 'account_number',
        'amount', 'status', 'confirmed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'confirmed_at' => 'datetime',
            'expires_at'   => 'datetime',
        ];
    }

    public function order(): BelongsTo       { return $this->belongsTo(Order::class); }
    public function confirmation(): HasOne   { return $this->hasOne(PaymentConfirmation::class); }

    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isConfirmed(): bool  { return $this->status === 'confirmed'; }
    public function isExpired(): bool    { return $this->status === 'expired'; }

    public function methodLabel(): string
    {
        return config('zyura.payment_methods')[$this->method]['label'] ?? $this->method;
    }
}
