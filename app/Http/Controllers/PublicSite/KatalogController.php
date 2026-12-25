<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\UmkmProfile;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request, RecommendationService $recommendation)
    {
        $products = $this->query($request)->paginate(config('zyura.pagination.public'))->withQueryString();

        $categories = Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get();
        $mitra      = UmkmProfile::where('status', 'active')->orderBy('business_name')->get(['id', 'business_name', 'slug']);

        $rekomendasi = collect();

        if ($request->filled('q')) {
            $rekomendasi = $recommendation->forQuery((string) $request->q, 4);
        }

        return view('public.katalog.index', compact('products', 'categories', 'mitra', 'rekomendasi'));
    }

    public function category(Request $request, Category $category, RecommendationService $recommendation)
    {
        $request->merge(['kategori' => $category->slug]);

        $products = $this->query($request)->paginate(config('zyura.pagination.public'))->withQueryString();

        $categories = Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get();
        $mitra      = UmkmProfile::where('status', 'active')->orderBy('business_name')->get(['id', 'business_name', 'slug']);
        $rekomendasi = collect();

        return view('public.katalog.index', compact('products', 'categories', 'mitra', 'rekomendasi', 'category'));
    }

    public function show(Request $request, Product $product, RecommendationService $recommendation)
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'category', 'umkmProfile', 'priceOptions' => fn ($q) => $q->where('is_active', true)->orderBy('sell_price')]);

        // Etalase Bakul yang menjual produk ini (harga jual & toko penjual transparan).
        $etalase = ResellerProduct::query()
            ->where('product_id', $product->id)
            ->where('is_listed', true)
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->with(['partnership.bakulUser.bakulProfile', 'priceOption'])
            ->get()
            ->sortBy(fn ($row) => $row->sellPrice());

        $rekomendasi = $recommendation->forProduct($product, 4);

        $reviews = $product->reviews()->with('user')->latest()->limit(5)->get();
        $avgRating = round((float) ($product->reviews()->avg('rating') ?? $product->rating), 1);

        return view('public.katalog.show', compact('product', 'etalase', 'rekomendasi', 'reviews', 'avgRating'));
    }

    private function query(Request $request)
    {
        // Harga yang dilihat Pembeli adalah harga jual etalase Bakul, bukan harga dasar Mitra.
        $priceSql = $this->etalasePriceSql();

        return Product::query()
            ->active()
            ->with([
                'images', 'category', 'umkmProfile',
                'resellerProducts' => fn ($r) => $r
                    ->where('is_listed', true)
                    ->where('stock_available', '>', 0)
                    ->whereHas('partnership', fn ($p) => $p->where('status', 'active'))
                    ->with(['partnership.bakulUser.bakulProfile', 'priceOption']),
            ])
            ->select('products.*')
            ->selectRaw("{$priceSql} as harga_etalase")
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = trim((string) $request->q);
                $q->where(function ($w) use ($term): void {
                    $w->where('name', 'like', "%{$term}%")
                        ->orWhere('short_description', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('umkmProfile', fn ($u) => $u->where('business_name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('kategori'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->kategori)))
            ->when($request->filled('mitra'), fn ($q) => $q->whereHas('umkmProfile', fn ($u) => $u->where('slug', $request->mitra)))
            ->when($request->filled('harga_min'), fn ($q) => $q->whereRaw("{$priceSql} >= ?", [(float) $request->harga_min]))
            ->when($request->filled('harga_max'), fn ($q) => $q->whereRaw("{$priceSql} <= ?", [(float) $request->harga_max]))
            ->when($request->boolean('tersedia'), fn ($q) => $q->whereRaw("{$priceSql} is not null"))
            ->when($request->get('urut') === 'termurah', fn ($q) => $q->orderByRaw("({$priceSql}) is null, {$priceSql} asc"))
            ->when($request->get('urut') === 'termahal', fn ($q) => $q->orderByRaw("({$priceSql}) is null, {$priceSql} desc"))
            ->when($request->get('urut') === 'populer', fn ($q) => $q->orderByDesc('sold_count'))
            ->when(! in_array($request->get('urut'), ['termurah', 'termahal', 'populer'], true), fn ($q) => $q->latest());
    }

    /**
     * Subquery harga jual terendah dari etalase Bakul yang benar-benar siap kirim.
     */
    private function etalasePriceSql(): string
    {
        return "(select min(po.sell_price) from reseller_products rp inner join price_options po on po.id = rp.price_option_id inner join partnerships pa on pa.id = rp.partnership_id and pa.status = 'active' where rp.product_id = products.id and rp.is_listed = 1 and rp.stock_available > 0)";
    }
}
