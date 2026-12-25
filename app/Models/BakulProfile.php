<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BakulProfile extends Model
{
    protected $fillable = [
        'user_id', 'store_name', 'slug', 'logo', 'description',
        'phone', 'address', 'region_id', 'province', 'city',
        'qris_image', 'qris_payload',
        'rating', 'status', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'rating'      => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BakulProfile $p) {
            $p->slug ??= Str::slug($p->store_name) . '-' . Str::random(5);
        });
    }

    public function getRouteKeyName(): string { return 'slug'; }

    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function region(): BelongsTo { return $this->belongsTo(Region::class); }

    public function partnerships(): HasMany
    {
        return $this->hasMany(Partnership::class, 'bakul_user_id', 'user_id');
    }

    public function activePartnerships(): HasMany
    {
        return $this->partnerships()->where('status', 'active');
    }

    public function resellerProducts(): HasMany
    {
        return $this->hasMany(ResellerProduct::class, 'partnership_id')
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'));
    }

    public function logoUrl(): string
    {
        if ($this->logo && Storage::disk('public')->exists($this->logo)) {
            return Storage::disk('public')->url($this->logo);
        }
        return asset('assets/img/store-default.svg');
    }

    public function isActive(): bool { return $this->status === 'active'; }
}
