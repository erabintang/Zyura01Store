<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UmkmProfile extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'slug', 'logo', 'banner',
        'description', 'phone', 'address', 'region_id',
        'province', 'city', 'postal_code', 'qris_image', 'qris_payload', 'rating',
        'total_products', 'total_bakul', 'status', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'rating'       => 'decimal:2',
            'verified_at'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (UmkmProfile $p) {
            $p->slug ??= Str::slug($p->business_name) . '-' . Str::random(5);
        });
    }

    public function getRouteKeyName(): string { return 'slug'; }

    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function region(): BelongsTo     { return $this->belongsTo(Region::class); }

    public function products(): HasMany     { return $this->hasMany(Product::class); }
    public function partnerships(): HasMany { return $this->hasMany(Partnership::class); }
    public function settlements(): HasMany  { return $this->hasMany(Settlement::class); }

    public function activeBakul(): HasMany
    {
        return $this->partnerships()->where('status', 'active');
    }

    public function logoUrl(): string
    {
        if ($this->logo && Storage::disk('public')->exists($this->logo)) {
            return Storage::disk('public')->url($this->logo);
        }
        return asset('assets/img/store-default.svg');
    }

    public function isActive(): bool { return $this->status === 'active'; }

    public function getQrisPath(): ?string
    {
        return $this->qris_image ?? null;
    }

    public function activeBankAccounts()
    {
        return $this->user->bankAccounts();
    }
}
