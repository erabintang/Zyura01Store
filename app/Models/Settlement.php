<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Settlement extends Model
{
    protected $fillable = [
        'partnership_id', 'bakul_user_id', 'umkm_profile_id',
        'settlement_number', 'total_sales', 'total_commission',
        'amount_due', 'amount_paid', 'platform_fee_total',
        'status', 'due_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_sales'       => 'decimal:2',
            'total_commission'  => 'decimal:2',
            'amount_due'        => 'decimal:2',
            'amount_paid'       => 'decimal:2',
            'platform_fee_total'=> 'decimal:2',
            'due_date'          => 'date',
        ];
    }

    public function partnership(): BelongsTo  { return $this->belongsTo(Partnership::class); }
    public function bakulUser(): BelongsTo    { return $this->belongsTo(User::class, 'bakul_user_id'); }
    public function umkmProfile(): BelongsTo  { return $this->belongsTo(UmkmProfile::class); }
    public function details(): HasMany        { return $this->hasMany(SettlementDetail::class); }
    public function payments(): HasMany       { return $this->hasMany(SettlementPayment::class); }

    public function remainingBalance(): float
    {
        return max(0, (float) $this->amount_due - (float) $this->amount_paid);
    }

    /**
     * Total sisa utang setoran (amount_due - amount_paid) untuk filter tertentu.
     * Dipakai halaman Mitra, Bakul, Admin, dan dasbor agar tidak menghitung dobel.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function outstandingTotal(array $filters = []): float
    {
        $query = static::query()->whereIn('status', ['open', 'partial', 'overdue']);

        foreach ($filters as $column => $value) {
            $query->where($column, $value);
        }

        $row = $query->selectRaw('COALESCE(SUM(amount_due - amount_paid), 0) as total')->first();

        return (float) ($row->total ?? 0);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->status !== 'paid';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'open'    => 'Belum Dibayar',
            'partial' => 'Dibayar Sebagian',
            'paid'    => 'Lunas',
            'overdue' => 'Jatuh Tempo',
            default   => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'open'    => 'warning',
            'partial' => 'info',
            'paid'    => 'success',
            'overdue' => 'danger',
            default   => 'secondary',
        };
    }

    public static function generateNumber(): string
    {
        return 'STL-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
    }
}
