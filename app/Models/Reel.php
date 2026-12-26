<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reel extends Model
{
    protected $fillable = [
        'bakul_profile_id', 'description', 'video_path',
        'video_mime', 'video_size', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'video_size' => 'integer',
        ];
    }

    public function bakulProfile(): BelongsTo
    {
        return $this->belongsTo(BakulProfile::class);
    }

    public function resellerProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            ResellerProduct::class,
            'reel_product',
            'reel_id',
            'reseller_product_id'
        )->withTimestamps();
    }

    public function videoUrl(): string
    {
        return route('reels.video', $this);
    }
}
