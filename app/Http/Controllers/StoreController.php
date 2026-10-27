<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $query = Store::query()
            ->where('status', 'active')
            ->withCount(['products' => fn ($product) => $product->active()]);

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q').'%');
        }

        if ($request->filled('province')) {
            $query->where('province', $request->string('province'));
        }

        if ($request->filled('category')) {
            $query->whereHas('products.category', fn ($category) => $category->where('slug', $request->string('category')));
        }

        $sort = $request->string('sort', 'official')->toString();
        $sort === 'az' ? $query->orderBy('name') : $query->orderByDesc('is_official')->orderByDesc('rating');

        return view('stores.index', [
            'stores' => $query->paginate(12)->withQueryString(),
            'categories' => Category::query()->parents()->orderBy('sort_order')->get(),
            'provinces' => config('smexpo.provinces'),
            'filters' => $request->only(['q', 'province', 'category', 'sort']),
        ]);
    }

    public function show(Store $store): View
    {
        abort_unless($store->status === 'active', 404);

        $products = $store->products()
            ->active()
            ->with(['store', 'images'])
            ->paginate(16);

        return view('stores.show', [
            'store' => $store->load('user'),
            'products' => $products,
            'categories' => Category::query()->parents()->orderBy('sort_order')->get(),
            'totalSold' => (int) $store->products()->sum('sold_count'),
        ]);
    }
}
