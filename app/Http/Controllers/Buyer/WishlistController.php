<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $items = Wishlist::where('user_id', auth()->id())
            ->with(['product.images', 'product.category', 'product.umkmProfile'])
            ->latest()
            ->paginate(config('zyura.pagination.public'));

        return view('buyer.wishlist', compact('items'));
    }

    public function toggle(Request $request, Product $product)
    {
        $existing = Wishlist::where('user_id', $request->user()->id)->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            Wishlist::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
            $added = true;
        }

        if ($request->expectsJson() || $request->header('X-Async')) {
            return response()->json([
                'ok'      => true,
                'added'   => $added,
                'message' => $added ? 'Ditambahkan ke wishlist.' : 'Dihapus dari wishlist.',
            ]);
        }

        return back()->with('success', $added ? 'Ditambahkan ke wishlist.' : 'Dihapus dari wishlist.');
    }
}
