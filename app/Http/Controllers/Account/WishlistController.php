<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->wishlists()
            ->with(['product.store', 'product.images'])
            ->latest()
            ->paginate(12);

        return view('account.wishlist', [
            'items' => $items,
            'wishlistIds' => $request->user()->wishlists()->pluck('product_id')->all(),
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $existing = $request->user()->wishlists()->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();

            return back()->with('status', 'Produk dihapus dari wishlist.');
        }

        $request->user()->wishlists()->create(['product_id' => $product->id]);

        return back()->with('status', 'Produk disimpan ke wishlist.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlists()->where('product_id', $product->id)->delete();

        return back()->with('status', 'Produk dihapus dari wishlist.');
    }
}
