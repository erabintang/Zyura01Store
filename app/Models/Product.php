<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id', 'category_id', 'name', 'slug', 'description', 'price',
        'discount_price', 'stock', 'sold_count', 'weight', 'condition',
        'min_order', 'rating', 'review_count', 'is_featured', 'is_new',
        'is_hamper', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'rating' => 'decimal:1',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'is_hamper' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->slug ??= Str::slug($product->name).'-'.Str::random(4);
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('store', fn ($q) => $q->where('status', 'active'));
    }

    public function finalPrice(): float
    {
        return (float) ($this->discount_price ?? $this->price);
    }

    public function hasDiscount(): bool
    {
        return $this->discount_price !== null && (float) $this->discount_price < (float) $this->price;
    }

    public function discountPercent(): int
    {
        if (! $this->hasDiscount() || (float) $this->price <= 0) {
            return 0;
        }

        return (int) round((1 - $this->finalPrice() / (float) $this->price) * 100);
    }

    public function imageUrl(): string
    {
        $path = $this->images()->orderBy('sort_order')->value('path');

        return $path ? asset($path) : asset('assets/img/products/p01.jpg');
    }

    public function isWishlisted(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        return Wishlist::where('user_id', auth()->id())->where('product_id', $this->id)->exists();
    }

    public function priceLabel(): string
    {
        return 'Rp'.number_format($this->finalPrice(), 0, ',', '.');
    }
}
