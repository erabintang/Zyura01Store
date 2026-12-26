<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'umkm_profile_id', 'category_id', 'name', 'slug',
        'description', 'short_description', 'base_price', 'stock_mitra',
        'weight', 'condition', 'min_order', 'rating', 'review_count',
        'sold_count', 'is_featured', 'is_active', 'tags',
    ];

    protected function casts(): array
    {
        return [
            'base_price'   => 'decimal:2',
            'rating'       => 'decimal:2',
            'is_featured'  => 'boolean',
            'is_active'    => 'boolean',
            'tags'         => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $p) {
            $p->slug ??= Str::slug($p->name) . '-' . Str::random(5);
        });
    }

    public function getRouteKeyName(): string { return 'slug'; }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------
    public function umkmProfile(): BelongsTo { return $this->belongsTo(UmkmProfile::class); }
    public function category(): BelongsTo    { return $this->belongsTo(Category::class); }
    public function images(): HasMany        { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function priceOptions(): HasMany  { return $this->hasMany(PriceOption::class); }
    public function reviews(): HasMany       { return $this->hasMany(Review::class); }
    public function resellerProducts(): HasMany { return $this->hasMany(ResellerProduct::class); }
    public function orderItems(): HasMany       { return $this->hasMany(OrderItem::class); }
    public function stockMovements(): HasMany   { return $this->hasMany(StockMovement::class); }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->whereHas('umkmProfile', fn ($u) => $u->where('status', 'active'));
    }

    /** Produk yang benar-benar tersedia di etalase aktif (stok > 0). */
    public function scopeInEtalase(Builder $q): Builder
    {
        return $q->whereHas('resellerProducts', fn ($r) => $r
            ->where('is_listed', true)
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($p) => $p->where('status', 'active')));
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(function ($w) use ($term) {
            $w->where('name', 'like', "%{$term}%")
              ->orWhere('short_description', 'like', "%{$term}%")
              ->orWhereJsonContains('tags', $term);
        });
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------
    public function primaryImage(): ?ProductImage
    {
        return $this->images()->where('is_primary', true)->first()
            ?? $this->images()->first();
    }

    public function imageUrl(): string
    {
        $img = $this->primaryImage();
        if ($img) {
            if (str_starts_with($img->path, 'http')) {
                return $img->path;
            }

            return str_starts_with($img->path, 'assets/')
                ? asset($img->path)
                : asset('storage/' . $img->path);
        }
        return asset('assets/img/product-default.svg');
    }

    /**
     * Harga jual publik terendah dari opsi harga Mitra.
     * Harga dasar (modal Mitra) tidak pernah dipakai sebagai harga Pembeli.
     */
    public function lowestSellPrice(): float
    {
        $opt = $this->priceOptions()->where('is_active', true)->orderBy('sell_price')->first();

        return $opt ? (float) $opt->sell_price : 0.0;
    }

    public function activePriceOptions()
    {
        return $this->priceOptions()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
            ->orderBy('sell_price')
            ->get();
    }

    /** Semua teks untuk TF-IDF recommendation engine */
    public function contentBag(): string
    {
        $tags = is_array($this->tags) ? implode(' ', $this->tags) : ($this->tags ?? '');
        return implode(' ', array_filter([
            $this->name,
            $this->short_description,
            $this->category?->name,
            $tags,
        ]));
    }

    public function tagsArray(): array
    {
        return is_array($this->tags) ? $this->tags : [];
    }
}
