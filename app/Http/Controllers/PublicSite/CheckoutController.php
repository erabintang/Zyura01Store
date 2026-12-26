<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly ShippingService $shipping,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $cart = $user->cart?->load([
            'items.product.images',
            'items.resellerProduct.partnership.bakulUser.bakulProfile',
            'items.resellerProduct.partnership.umkmProfile',
            'items.resellerProduct.priceOption',
            'items.priceOption',
        ]);

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $priceChanges = $cart->items->filter(fn ($item) => $item->hasPriceChanged())->values();
        $subtotal     = (float) $cart->items->sum(fn ($item) => $item->currentSubtotal());
        $addresses    = $user->addresses()->orderByDesc('is_primary')->get();
        $primaryAddr  = $user->primaryAddress();
        $bakul        = $cart->items->first()->resellerProduct?->partnership?->bakulUser?->bakulProfile;
        $couriers     = $this->shipping->options($primaryAddr, $bakul?->city, $bakul?->province);
        $shippingCost = (float) ($couriers[array_key_first($couriers)]['cost'] ?? 0);
        $platformFee  = $this->orders->calculatePlatformFee($subtotal + $shippingCost);
        $bakulStore   = $bakul?->store_name;
        $mitraName    = $cart->items->first()->resellerProduct?->partnership?->umkmProfile?->business_name;

        return view('public.checkout', compact(
            'cart', 'subtotal', 'platformFee', 'addresses', 'primaryAddr', 'couriers', 'bakulStore', 'mitraName', 'shippingCost', 'priceChanges'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id'  => ['required', 'exists:addresses,id'],
            'courier'     => ['required', 'string', 'in:' . implode(',', array_keys(config('zyura.couriers')))],
            'notes'       => ['nullable', 'string', 'max:500'],
            'setuju'      => ['accepted'],
            'pickup_mode' => ['nullable', 'boolean'], // true jika ambil & bayar di tempat
            'setuju_harga_baru' => ['nullable', 'boolean'],
        ]);

        $user    = $request->user();
        $address = $user->addresses()->findOrFail($data['address_id']);
        $cart    = $user->cart;
        $bakul   = $cart->items()->with('resellerProduct.partnership.bakulUser.bakulProfile')->first()
            ?->resellerProduct?->partnership?->bakulUser?->bakulProfile;
        $shippingOptions = $this->shipping->options($address, $bakul?->city, $bakul?->province);
        $courier = $shippingOptions[$data['courier']] ?? null;

        if (! $courier) {
            return back()->withInput()->with('error', 'Layanan pengiriman tidak tersedia.');
        }

        try {
            $isPickup = !empty($data['pickup_mode']) && $data['courier'] === 'pickup';
            
            $order = $this->orders->createFromCart($user, $cart, $address, [
                'courier'            => $courier['label'] ?? $data['courier'],
                'courier_service'    => $courier['etd'] ?? null,
                'shipping_cost'      => $courier['cost'] ?? 0,
                'notes'              => $data['notes'] ?? null,
                'is_pickup_at_store' => $isPickup,
                'accept_price_changes' => (bool) ($data['setuju_harga_baru'] ?? false),
            ]);

            if ($request->expectsJson() || $request->header('X-Async')) {
                return response()->json([
                    'ok'       => true,
                    'message'  => 'Pesanan dibuat. Lanjut konfirmasi pembayaran.',
                    'redirect' => route('payment.thank-you', $order->order_number),
                ]);
            }

            return redirect()->route('payment.thank-you', $order->order_number)
                ->with('success', 'Pesanan berhasil dibuat. Silakan konfirmasi pembayaran.');
        } catch (\DomainException $e) {
            if ($request->expectsJson() || $request->header('X-Async')) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
