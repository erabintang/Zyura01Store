<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = config('smexpo.order_tabs');
        $status = $request->string('status', 'all')->toString();

        if (! array_key_exists($status, $tabs)) {
            $status = 'all';
        }

        $q = $request->string('q')->toString();

        $query = Order::with(['user', 'store'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('store', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        $counts = Order::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.orders', [
            'orders' => $query->paginate(12)->withQueryString(),
            'tabs' => $tabs,
            'activeTab' => $status,
            'counts' => $counts,
            'q' => $q,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'store', 'items', 'histories']);

        return view('admin.order-show', [
            'order' => $order,
        ]);
    }
}
