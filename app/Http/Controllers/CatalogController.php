<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category', 'sub', 'province', 'city', 'sort', 'hampers', 'min', 'max']);

        $query = Product::query()->active()->with(['store', 'images']);

        if (! empty($filters['q'])) {
            $keyword = $filters['q'];
            $query->where(function ($builder) use ($keyword) {
                $builder->where('name', 'like', "%{$keyword}%")
                    ->orWhereHas('store', fn ($store) => $store->where('name', 'like', "%{$keyword}%"));
            });
        }

        if (! empty($filters['sub'])) {
            $query->whereHas('category', fn ($category) => $category->where('slug', $filters['sub']));
        } elseif (! empty($filters['category'])) {
            $parent = Category::where('slug', $filters['category'])->first();
            if ($parent) {
                $ids = $parent->children()->pluck('id')->push($parent->id);
                $query->whereIn('category_id', $ids);
            }
        }

        if (! empty($filters['province'])) {
            $query->whereHas('store', fn ($store) => $store->where('province', $filters['province']));
        }

        if (! empty($filters['city'])) {
            $query->whereHas('store', fn ($store) => $store->where('city', $filters['city']));
        }

        if (! empty($filters['hampers'])) {
            $query->where('is_hamper', true);
        }

        if (! empty($filters['min'])) {
            $query->whereRaw('COALESCE(discount_price, price) >= ?', [(float) $filters['min']]);
        }

        if (! empty($filters['max'])) {
            $query->whereRaw('COALESCE(discount_price, price) <= ?', [(float) $filters['max']]);
        }

        match ($filters['sort'] ?? 'relevance') {
            'newest' => $query->latest(),
            'price_low' => $query->orderByRaw('COALESCE(discount_price, price) asc'),
            'price_high' => $query->orderByRaw('COALESCE(discount_price, price) desc'),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sold_count'),
        };

        $products = $query->paginate(20)->withQueryString();

        $categories = Category::query()
            ->parents()
            ->with(['children' => fn ($child) => $child->withCount(['products' => fn ($product) => $product->active()])])
            ->withCount(['products' => fn ($product) => $product->active()])
            ->orderBy('sort_order')
            ->get();

        return view('catalog.index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'provinces' => config('smexpo.provinces'),
            'cities' => ! empty($filters['province']) ? (config('smexpo.provinces')[$filters['province']] ?? []) : [],
            'activeCategory' => ! empty($filters['category']) ? $categories->firstWhere('slug', $filters['category']) : null,
            'wishlistIds' => $this->wishlistIds(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['store', 'category.parent', 'images']);

        $reviews = $product->reviews()->with('user')->latest()->take(5)->get();

        $related = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['store', 'images'])
            ->orderByDesc('sold_count')
            ->take(10)
            ->get();

        return view('catalog.show', [
            'product' => $product,
            'reviews' => $reviews,
            'related' => $related,
            'question' => request('question'),
            'wishlistIds' => $this->wishlistIds(),
            'ratingBreakdown' => $this->ratingBreakdown($product),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function wishlistIds(): array
    {
        if (! auth()->check()) {
            return [];
        }

        return Wishlist::where('user_id', auth()->id())->pluck('product_id')->all();
    }

    /**
     * @return array<int, int>
     */
    private function ratingBreakdown(Product $product): array
    {
        $rows = Review::query()
            ->selectRaw('rating, count(*) as total')
            ->where('product_id', $product->id)
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect(range(5, 1))->mapWithKeys(fn ($star) => [$star => (int) ($rows[$star] ?? 0)])->all();
    }
}
