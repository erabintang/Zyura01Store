<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request)
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items', 'bakulUser.bakulProfile', 'paymentConfirmation'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cari'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->cari;
                $w->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', "%{$term}%"));
            }))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->sampai))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('buyer.pesanan.index', [
            'orders' => $orders,
            'tabs'   => config('zyura.order_status'),
        ]);
    }

    public function show(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', auth()->id())
            ->with(['items.product', 'bakulUser.bakulProfile', 'umkmProfile', 'payment', 'paymentConfirmations.confirmedBy', 'histories'])
            ->firstOrFail();

        return view('buyer.pesanan.show', compact('order'));
    }

    public function cancel(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->where('user_id', auth()->id())->firstOrFail();
        $data  = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        try {
            $this->orders->cancelByBuyer($order, $data['reason'] ?? '');
            $message = 'Pesanan dibatalkan.';
        } catch (\DomainException $e) {
            $message = $e->getMessage();

            return back()->with('error', $message);
        }

        return back()->with('success', $message);
    }

    public function complete(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->where('user_id', auth()->id())->firstOrFail();

        if ($order->status !== Order::SHIPPED) {
            return back()->with('error', 'Pesanan belum dikirim.');
        }

        try {
            $this->orders->advance($order, Order::COMPLETED, 'Pesanan diterima pembeli.', $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Terima kasih! Pesanan ditandai selesai.');
    }

    public function review(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', auth()->id())
            ->with('items')
            ->firstOrFail();

        if ($order->status !== Order::COMPLETED) {
            return back()->with('error', 'Ulasan dapat dikirim setelah pesanan selesai.');
        }

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'rating'     => ['required', 'integer', 'min:1', 'max:5'],
            'comment'    => ['nullable', 'string', 'max:1000'],
        ]);

        Review::updateOrCreate(
            ['user_id' => auth()->id(), 'product_id' => $data['product_id'], 'order_id' => $order->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]
        );

        return back()->with('success', 'Ulasan kamu tersimpan. Terima kasih!');
    }
}
