<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Partnership extends Model
{
    protected $fillable = [
        'umkm_profile_id', 'bakul_user_id', 'status', 'notes',
        'rejection_reason', 'mitra_approved_at', 'bakul_approved_at',
        'activated_at', 'terminated_at',
    ];

    protected function casts(): array
    {
        return [
            'mitra_approved_at' => 'datetime',
            'bakul_approved_at' => 'datetime',
            'activated_at'      => 'datetime',
            'terminated_at'     => 'datetime',
        ];
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------
    public function umkmProfile(): BelongsTo  { return $this->belongsTo(UmkmProfile::class); }
    public function bakulUser(): BelongsTo    { return $this->belongsTo(User::class, 'bakul_user_id'); }
    public function agreements(): HasMany     { return $this->hasMany(PartnershipAgreement::class); }
    public function distributions(): HasMany  { return $this->hasMany(Distribution::class); }
    public function resellerProducts(): HasMany { return $this->hasMany(ResellerProduct::class); }
    public function stockMovements(): HasMany  { return $this->hasMany(StockMovement::class); }
    public function settlements(): HasMany     { return $this->hasMany(Settlement::class); }
    public function restockRequests(): HasMany { return $this->hasMany(RestockRequest::class); }

    public function currentAgreement(): HasOne
    {
        return $this->hasOne(PartnershipAgreement::class)->where('is_current', true);
    }

    // ----------------------------------------------------------------
    // Status helpers
    // ----------------------------------------------------------------
    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isApproved(): bool   { return $this->status === 'approved'; }
    public function isActive(): bool     { return $this->status === 'active'; }
    public function isRejected(): bool   { return $this->status === 'rejected'; }
    public function isSuspended(): bool  { return $this->status === 'suspended'; }

    public function statusLabel(): string
    {
        return config('zyura.partnership_status')[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending'    => 'warning',
            'approved'   => 'info',
            'active'     => 'success',
            'rejected'   => 'danger',
            'suspended'  => 'secondary',
            'terminated' => 'dark',
            default      => 'secondary',
        };
    }

    /** Kemitraan menjadi aktif setelah kedua pihak menyetujui */
    public function canActivate(): bool
    {
        return $this->status === 'approved'
            && $this->mitra_approved_at !== null
            && $this->bakul_approved_at !== null;
    }
}
