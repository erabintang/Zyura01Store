<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $orders = Order::where('umkm_profile_id', $umkm->id)
            ->with(['buyer', 'bakulUser.bakulProfile', 'items'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cari'), fn ($q) => $q->where('order_number', 'like', '%' . $request->cari . '%'))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('mitra.pesanan.index', [
            'orders' => $orders,
            'tabs'   => config('zyura.order_status'),
        ]);
    }

    public function show(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('umkm_profile_id', $request->user()->umkmProfile->id)
            ->with(['items', 'buyer', 'bakulUser.bakulProfile', 'payment', 'paymentConfirmations', 'histories'])
            ->firstOrFail();

        return view('mitra.pesanan.show', compact('order'));
    }

    public function advance(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('umkm_profile_id', $request->user()->umkmProfile->id)
            ->firstOrFail();

        $data = $request->validate([
            'status'          => ['required', 'in:shipped,completed,cancelled'],
            'note'            => ['nullable', 'string', 'max:300'],
            'tracking_number' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $this->orders->advance($order, $data['status'], $data['note'] ?? null, $request->user(), $data['tracking_number'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status pesanan diperbarui dan pembeli dikabari lewat email.');
    }
}
