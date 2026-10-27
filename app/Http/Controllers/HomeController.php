<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Video;
use App\Models\Wishlist;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $base = Product::query()->active()->with(['store', 'images']);

        return view('home', [
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get(),
            'categories' => Category::query()->parents()->with('children')->orderBy('sort_order')->get(),
            'hampers' => (clone $base)->where('is_hamper', true)->orderByDesc('sold_count')->take(6)->get(),
            'newProducts' => (clone $base)->latest()->take(12)->get(),
            'recommended' => (clone $base)->orderByDesc('rating')->orderByDesc('sold_count')->take(6)->get(),
            'bestsellers' => (clone $base)->orderByDesc('sold_count')->take(18)->get(),
            'stores' => Store::query()
                ->where('status', 'active')
                ->where('is_official', true)
                ->withCount(['products' => fn ($query) => $query->active()])
                ->orderByDesc('rating')
                ->take(5)
                ->get(),
            'videos' => Video::orderBy('sort_order')->take(5)->get(),
            'wishlistIds' => $this->wishlistIds(),
        ]);
    }

    public function video(Video $video): View
    {
        $related = Video::whereKeyNot($video->id)->orderBy('sort_order')->take(5)->get();

        return view('videos.show', compact('video', 'related'));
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
}
