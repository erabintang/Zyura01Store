<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $tabs = config('smexpo.order_tabs');
        $status = $request->string('status', 'all')->toString();

        if (! array_key_exists($status, $tabs)) {
            $status = 'all';
        }

        $query = Order::where('store_id', $store->id)->with(['user', 'items'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $counts = Order::where('store_id', $store->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('seller.orders', [
            'store' => $store,
            'orders' => $query->paginate(10)->withQueryString(),
            'tabs' => $tabs,
            'activeTab' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Order $order): View|RedirectResponse
    {
        if ($order->store_id !== $request->user()->store->id) {
            abort(403);
        }

        $order->load(['user', 'items', 'histories']);

        return view('seller.order-show', [
            'store' => $request->user()->store,
            'order' => $order,
        ]);
    }

    /**
     * Penjual menggeser status pesanan ke tahap berikutnya (konfirmasi -> kemas -> kirim).
     */
    public function advance(Request $request, Order $order): RedirectResponse
    {
        if ($order->store_id !== $request->user()->store->id) {
            abort(403);
        }

        $next = match ($order->status) {
            Order::WAITING_CONFIRMATION => Order::PACKING,
            Order::PACKING => Order::SHIPPED,
            default => null,
        };

        if ($next === null) {
            return back()->with('error', 'Pesanan ini tidak dapat diproses lebih lanjut.');
        }

        if (! $order->transitionTo($next, null, 'seller')) {
            return back()->with('error', 'Perubahan status pesanan gagal diterapkan.');
        }

        $label = match ($next) {
            Order::PACKING => 'sedang dikemas',
            Order::SHIPPED => 'dikirim ke pembeli',
            default => $next,
        };

        return back()->with('status', 'Pesanan '.$order->order_number.' kini '.$label.'.');
    }
}
