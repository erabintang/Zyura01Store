<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RestockRequest extends Model
{
    protected $fillable = [
        'partnership_id', 'product_id', 'price_option_id', 'quantity', 'notes',
        'status', 'requested_by', 'decided_by', 'decided_at',
        'rejection_reason', 'distribution_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function partnership(): BelongsTo { return $this->belongsTo(Partnership::class); }
    public function product(): BelongsTo     { return $this->belongsTo(Product::class); }
    public function priceOption(): BelongsTo { return $this->belongsTo(PriceOption::class); }
    public function requester(): BelongsTo   { return $this->belongsTo(User::class, 'requested_by'); }
    public function decider(): BelongsTo     { return $this->belongsTo(User::class, 'decided_by'); }
    public function distribution(): BelongsTo { return $this->belongsTo(Distribution::class); }

    public function payments(): HasMany { return $this->hasMany(RestockPayment::class); }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(RestockPayment::class)->latestOfMany();
    }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isApproved(): bool { return $this->status === 'approved'; }

    /** Sudah disetujui tetapi stok belum dikirim (menunggu pembayaran/verifikasi). */
    public function awaitsPayment(): bool
    {
        return $this->isApproved() && $this->distribution_id === null;
    }

    public function isDelivered(): bool
    {
        return $this->distribution_id !== null;
    }

    public function paymentStatusLabel(): string
    {
        $payment = $this->latestPayment;

        if ($this->isDelivered()) {
            return 'Stok Dikirim';
        }

        return match ($payment?->status) {
            'pending'  => 'Menunggu Verifikasi Pembayaran',
            'verified' => 'Pembayaran Terverifikasi',
            'rejected' => 'Pembayaran Ditolak',
            default    => $this->isApproved() ? 'Belum Dibayar' : '—',
        };
    }

    public function paymentStatusColor(): string
    {
        $payment = $this->latestPayment;

        if ($this->isDelivered()) {
            return 'success';
        }

        return match ($payment?->status) {
            'pending'  => 'warning',
            'verified' => 'success',
            'rejected' => 'danger',
            default    => $this->isApproved() ? 'danger' : 'secondary',
        };
    }

    public function statusLabel(): string
    {
        return [
            'pending'   => 'Menunggu Mitra',
            'approved'  => 'Disetujui — Menunggu Pembayaran',
            'rejected'  => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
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

    /** Nilai barang yang harus disetor Bakul ke Mitra (harga dasar × jumlah). */
    public function estimatedCost(): float
    {
        return (float) ($this->product?->base_price ?? 0) * $this->quantity;
    }
}
