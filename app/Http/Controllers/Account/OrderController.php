<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = config('smexpo.order_tabs');
        $status = $request->string('status', 'all')->toString();

        if (! array_key_exists($status, $tabs)) {
            $status = 'all';
        }

        $query = $request->user()->orders()
            ->with(['items', 'store'])
            ->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $counts = $request->user()->orders()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        return view('account.orders.index', [
            'orders' => $query->paginate(8)->withQueryString(),
            'tabs' => $tabs,
            'activeTab' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load(['items.product.images', 'store', 'histories']);

        return view('account.orders.show', [
            'order' => $order,
            'channel' => config('smexpo.payment_channels.'.$order->payment_method),
            'timeline' => $order->timeline(),
        ]);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        // Jalur simulasi hanya untuk demo pengembangan. Saat produksi
        // (PAYMENT_DEMO_MODE mati) pesanan tidak boleh ditandai lunas
        // tanpa pembayaran sungguhan lewat gateway.
        if (! config('payment.demo', false)) {
            return back()->with('error', 'Simulasi pembayaran dinonaktifkan. Selesaikan pembayaran melalui gateway yang tersedia.');
        }

        if (! $order->transitionTo(Order::WAITING_CONFIRMATION, 'Pembayaran disimulasikan pembeli (mode demo).', 'customer')) {
            return back()->with('error', 'Status pesanan ini tidak dapat diubah menjadi menunggu konfirmasi.');
        }

        return back()->with('status', 'Pembayaran diterima. Pesanan menunggu konfirmasi penjual.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:200'],
        ]);

        if (! $order->transitionTo(Order::CANCELLED, $validated['cancel_reason'] ?? 'Dibatalkan oleh pembeli.', 'customer')) {
            return back()->with('error', 'Pesanan yang sudah dikirim tidak dapat dibatalkan.');
        }

        $order->forceFill([
            'cancel_reason' => $validated['cancel_reason'] ?? 'Dibatalkan oleh pembeli.',
        ])->save();

        $order->items()->with('product')->get()->each(function ($item): void {
            $item->product?->increment('stock', $item->quantity);
        });

        return back()->with('status', 'Pesanan dibatalkan.');
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! $order->transitionTo(Order::COMPLETED, 'Pesanan diterima dengan baik oleh pembeli.', 'customer')) {
            return back()->with('error', 'Pesanan belum dikirim, status belum bisa diselesaikan.');
        }

        return back()->with('status', 'Terima kasih! Pesanan telah selesai. Jangan lupa beri ulasan.');
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== Order::COMPLETED) {
            return back()->with('error', 'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai.');
        }

        $validated = $request->validate([
            'product_id' => [
                'required',
                Rule::exists('order_items', 'product_id')->where('order_id', $order->id),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'product_id.exists' => 'Produk tidak termasuk dalam pesanan ini.',
            'rating.required' => 'Pilih rating bintang terlebih dahulu.',
        ]);

        Review::updateOrCreate(
            [
                'order_id' => $order->id,
                'product_id' => $validated['product_id'],
                'user_id' => $request->user()->id,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        $product = $order->items->firstWhere('product_id', $validated['product_id'])?->product;

        if ($product) {
            $product->forceFill([
                'rating' => round((float) $product->reviews()->avg('rating'), 1),
                'review_count' => $product->reviews()->count(),
            ])->save();
        }

        return back()->with('status', 'Terima kasih! Ulasan Anda sudah tersimpan.');
    }
}
