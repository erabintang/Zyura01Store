<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request)
    {
        $orders = Order::where('bakul_user_id', $request->user()->id)
            ->with(['buyer', 'items', 'payment', 'paymentConfirmation'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cari'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->cari;
                $w->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', "%{$term}%"));
            }))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('bakul.pesanan.index', [
            'orders' => $orders,
            'tabs'   => config('zyura.order_status'),
        ]);
    }

    public function show(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('bakul_user_id', $request->user()->id)
            ->with(['items.product', 'buyer', 'umkmProfile', 'payment', 'paymentConfirmations', 'histories'])
            ->firstOrFail();

        return view('bakul.pesanan.show', compact('order'));
    }

    public function advance(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('bakul_user_id', $request->user()->id)
            ->firstOrFail();

        $data = $request->validate([
            'status'          => ['required', 'in:processing,shipped,completed'],
            'note'            => ['nullable', 'string', 'max:300'],
            'tracking_number' => ['nullable', 'string', 'max:60'],
        ]);

        if ($data['status'] === 'shipped' && empty($data['tracking_number']) && empty($order->tracking_number)) {
            return back()->with('error', 'Isi nomor resi sebelum menandai pesanan dikirim.');
        }

        try {
            $this->orders->advance($order, $data['status'], $data['note'] ?? null, $request->user(), $data['tracking_number'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status diperbarui. Pembeli menerima email pemberitahuan.');
    }
}
