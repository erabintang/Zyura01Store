<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $cart = Cart::forUser($request->user())
            ->load(['items.product.store', 'items.product.images']);

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $groups = $cart->items->groupBy(fn ($item) => $item->product?->store_id);
        $subtotal = $cart->subtotal();

        $couriers = config('smexpo.couriers');
        $selectedCourier = array_key_first($couriers);
        $shippingCost = $couriers[$selectedCourier]['cost'] * $groups->count();

        return view('checkout.index', [
            'cart' => $cart,
            'groups' => $groups,
            'subtotal' => $subtotal,
            'shippingCost' => $shippingCost,
            'total' => $subtotal + $shippingCost,
            'addresses' => $request->user()->addresses()->orderByDesc('is_primary')->latest()->get(),
            'paymentChannels' => config('smexpo.payment_channels'),
            'couriers' => $couriers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $channels = config('smexpo.payment_channels');
        $couriers = config('smexpo.couriers');

        $validated = $request->validate([
            'address_id' => [
                'required',
                Rule::exists('addresses', 'id')->where('user_id', $request->user()->id),
            ],
            'payment_method' => ['required', Rule::in(array_keys($channels))],
            'courier' => ['required', Rule::in(array_keys($couriers))],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'address_id.required' => 'Pilih alamat pengiriman terlebih dahulu.',
            'address_id.exists' => 'Alamat pengiriman tidak valid.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'courier.required' => 'Pilih kurir pengiriman.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $cart = Cart::forUser($request->user())
            ->load(['items.product']);

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        foreach ($cart->items as $item) {
            if (! $item->product || ! $item->product->is_active || $item->quantity > $item->product->stock) {
                return redirect()->route('cart.index')
                    ->with('error', 'Stok produk "'.($item->product?->name ?? 'tidak dikenal').'" tidak mencukupi. Silakan perbarui keranjang.');
            }
        }

        $address = $request->user()->addresses()->findOrFail($validated['address_id']);
        $channel = $channels[$validated['payment_method']];
        $courier = $couriers[$validated['courier']];
        $groups = $cart->items->groupBy(fn ($item) => $item->product->store_id);

        $orders = DB::transaction(function () use ($groups, $validated, $address, $channel, $courier, $request): array {
            $created = [];

            foreach ($groups as $storeId => $items) {
                $subtotal = (float) $items->sum(fn ($item) => $item->lineTotal());
                $shipping = (float) $courier['cost'];

                $order = Order::create([
                    'order_number' => Order::generateNumber(),
                    'user_id' => $request->user()->id,
                    'store_id' => $storeId,
                    'status' => Order::PENDING_PAYMENT,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shipping,
                    'discount' => 0,
                    'total' => $subtotal + $shipping,
                    'payment_method' => $channel['label'],
                    'payment_channel' => $channel['channel'],
                    'va_number' => $channel['prefix'].random_int(1000000000, 9999999999),
                    'courier' => $courier['label'],
                    'courier_service' => $courier['service'],
                    'shipping_address' => $address->toShippingArray(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($items as $item) {
                    $order->items()->create([
                        'product_id' => $item->product_id,
                        'product_name' => $item->product->name,
                        'product_image' => $item->product->images()->orderBy('sort_order')->value('path'),
                        'price' => $item->product->finalPrice(),
                        'quantity' => $item->quantity,
                        'subtotal' => $item->lineTotal(),
                    ]);

                    $item->product->decrement('stock', $item->quantity);
                    $item->product->increment('sold_count', $item->quantity);
                }

                $order->histories()->create([
                    'status' => Order::PENDING_PAYMENT,
                    'note' => 'Pesanan dibuat. Menunggu pembayaran melalui '.$channel['label'].'.',
                    'actor' => 'customer',
                ]);

                $created[] = $order;
            }

            return $created;
        });

        $cart->items()->delete();

        return redirect()->route('checkout.success', $orders[0])
            ->with('status', 'Pesanan berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.');
    }

    public function success(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load(['items', 'store']);

        return view('checkout.success', [
            'order' => $order,
            'channel' => config('smexpo.payment_channels.'.$order->payment_method, null),
        ]);
    }
}
