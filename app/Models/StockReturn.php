<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReturn extends Model
{
    protected $fillable = [
        'partnership_id', 'product_id', 'reseller_product_id', 'quantity',
        'reason', 'status', 'requested_by', 'decided_by', 'decided_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function partnership(): BelongsTo     { return $this->belongsTo(Partnership::class); }
    public function product(): BelongsTo         { return $this->belongsTo(Product::class); }
    public function resellerProduct(): BelongsTo { return $this->belongsTo(ResellerProduct::class); }
    public function requester(): BelongsTo       { return $this->belongsTo(User::class, 'requested_by'); }
    public function decider(): BelongsTo         { return $this->belongsTo(User::class, 'decided_by'); }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending'   => 'Menunggu Mitra',
            'approved'  => 'Disetujui — Stok Dikembalikan',
            'rejected'  => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default     => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending'   => 'warning',
            'approved'  => 'success',
            'rejected'  => 'danger',
            'cancelled' => 'secondary',
            default     => 'secondary',
        };
    }
}
