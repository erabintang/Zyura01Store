<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::query()
            ->with(['buyer', 'bakulUser.bakulProfile', 'umkmProfile', 'items'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cari'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->cari;
                $w->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', "%{$term}%"));
            }))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->sampai))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.pesanan.index', [
            'orders' => $orders,
            'tabs'   => config('zyura.order_status'),
        ]);
    }

    public function show(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['buyer', 'bakulUser.bakulProfile', 'umkmProfile', 'items', 'payment', 'paymentConfirmations.confirmedBy', 'histories'])
            ->firstOrFail();

        return view('admin.pesanan.show', compact('order'));
    }
}
