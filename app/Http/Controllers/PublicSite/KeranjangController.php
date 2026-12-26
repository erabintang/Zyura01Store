<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ResellerProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KeranjangController extends Controller
{
    public function index(Request $request)
    {
        // Tamu boleh melihat halaman keranjang (kosong) sebelum masuk.
        if (! $request->user()) {
            return view('public.keranjang', ['cart' => new Cart(), 'grouped' => collect()]);
        }

        $cart = $this->cart($request->user());

        $cart->load([
            'items.product.images',
            'items.resellerProduct.partnership.bakulUser.bakulProfile',
            'items.resellerProduct.partnership.umkmProfile',
            'items.resellerProduct.priceOption',
            'items.priceOption',
        ]);

        $grouped = $cart->items->groupBy(fn ($item) => $item->resellerProduct?->partnership?->bakul_user_id);

        return view('public.keranjang', compact('cart', 'grouped'));
    }

    public function store(Request $request, ResellerProduct $resellerProduct)
    {
        $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $quantity = (int) $request->input('quantity', 1);

        if (! $resellerProduct->is_listed || $resellerProduct->stock_available < 1) {
            return $this->respond($request, false, 'Produk sedang tidak tersedia di etalase.');
        }

        $partnership = $resellerProduct->partnership;
        if (! $partnership?->isActive()) {
            return $this->respond($request, false, 'Kemitraan toko tidak aktif.');
        }

        if ($quantity > $resellerProduct->stock_available) {
            $quantity = $resellerProduct->stock_available;
        }

        $cart = $this->cart($request->user());

        // Satu pesanan = satu toko Bakul + satu Mitra UMKM. Tolak campuran sejak keranjang.
        foreach ($cart->items()->with('resellerProduct.partnership')->get() as $line) {
            $seller = $line->resellerProduct?->partnership;

            if (! $seller) {
                continue;
            }

            if ($seller->bakul_user_id !== $partnership->bakul_user_id) {
                return $this->respond($request, false, 'Satu keranjang hanya bisa berisi produk dari satu toko Bakul. Selesaikan pesanan toko sebelumnya dulu.');
            }

            if ($seller->umkm_profile_id !== $partnership->umkm_profile_id) {
                return $this->respond($request, false, 'Satu pesanan hanya bisa berisi produk dari satu Mitra UMKM. Selesaikan pesanan Mitra sebelumnya dulu.');
            }
        }

        DB::transaction(function () use ($cart, $resellerProduct, $quantity): void {
            $existing = $cart->items()
                ->where('reseller_product_id', $resellerProduct->id)
                ->first();

            if ($existing) {
                $existing->update(['quantity' => min(99, $existing->quantity + $quantity)]);

                return;
            }

            $cart->items()->create([
                'product_id'          => $resellerProduct->product_id,
                'reseller_product_id' => $resellerProduct->id,
                'price_option_id'     => $resellerProduct->price_option_id,
                'quantity'            => $quantity,
                'price_at_add'        => $resellerProduct->sellPrice(),
            ]);
        });

        return $this->respond($request, true, 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $cartItem)
    {
        abort_unless($cartItem->cart?->user_id === $request->user()->id, 403);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);

        $max = (int) ($cartItem->resellerProduct?->stock_available ?? 0);
        if ($max > 0 && $data['quantity'] > $max) {
            return $this->respond($request, false, "Stok tersedia hanya {$max}.");
        }

        $cartItem->update(['quantity' => $data['quantity']]);

        return $this->respond($request, true, 'Jumlah diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        abort_unless($cartItem->cart?->user_id === $request->user()->id, 403);

        $cartItem->delete();

        return $this->respond($request, true, 'Item dihapus dari keranjang.');
    }

    private function cart($user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    private function respond(Request $request, bool $ok, string $message)
    {
        if ($request->expectsJson() || $request->header('X-Async')) {
            return response()->json([
                'ok'      => $ok,
                'message' => $message,
                'count'   => $request->user()?->cart?->items()->sum('quantity') ?? 0,
            ], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
