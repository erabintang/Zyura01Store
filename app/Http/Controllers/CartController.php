<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(): View
    {
        if (! auth()->check()) {
            return view('cart.index', [
                'cart' => null,
                'groups' => collect(),
                'subtotal' => 0,
            ]);
        }

        $cart = Cart::forUser(auth()->user())
            ->load(['items.product.store', 'items.product.images']);

        $groups = $cart->items->groupBy(fn (CartItem $item) => $item->product?->store_id);

        return view('cart.index', [
            'cart' => $cart,
            'groups' => $groups,
            'subtotal' => $cart->subtotal(),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.$product->stock],
        ], [
            'quantity.max' => 'Jumlah melebihi stok yang tersedia ('.$product->stock.').',
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $cart = Cart::forUser($request->user());

        $item = $cart->items()->firstOrCreate(
            ['product_id' => $product->id],
            ['quantity' => 0]
        );

        $newQuantity = min($item->quantity + $quantity, $product->stock);

        if ($newQuantity < 1) {
            return back()->with('error', 'Stok produk ini sedang habis.');
        }

        $item->update(['quantity' => $newQuantity]);

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return back()->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorizeItem($request, $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$cartItem->product->stock],
        ]);

        $cartItem->update(['quantity' => $validated['quantity']]);

        return back()->with('status', 'Jumlah produk diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorizeItem($request, $cartItem);

        $cartItem->delete();

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }

    private function authorizeItem(Request $request, CartItem $cartItem): void
    {
        $cart = Cart::forUser($request->user());

        abort_unless($cartItem->cart_id === $cart->id, 403);
    }
}
