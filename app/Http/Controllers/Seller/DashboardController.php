<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $now = Carbon::now();

        $orders = Order::where('store_id', $store->id);

        $paidStatuses = [Order::WAITING_CONFIRMATION, Order::PACKING, Order::SHIPPED, Order::COMPLETED];

        $revenue = (clone $orders)->whereIn('status', $paidStatuses)->sum('total');
        $revenueThisMonth = (clone $orders)->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $now->copy()->startOfMonth())
            ->sum('total');
        $itemsSold = (clone $orders)->whereIn('status', $paidStatuses)
            ->withSum('items', 'quantity')
            ->value('items_sum_quantity') ?? 0;

        // Dikelompokkan di PHP agar tidak bergantung pada fungsi tanggal
        // khusus MySQL (date_format) — tetap jalan di SQLite/PostgreSQL.
        $revenueByMonth = (clone $orders)->whereIn('status', $paidStatuses)
            ->where('created_at', '>=', $now->copy()->subMonths(11)->startOfMonth())
            ->get(['created_at', 'total'])
            ->groupBy(fn (Order $order) => $order->created_at->format('Y-m'))
            ->map(fn ($orders) => (float) $orders->sum(fn (Order $order) => (float) $order->total));

        $chart = collect(range(11, 0))->map(function (int $back) use ($now, $revenueByMonth) {
            $month = $now->copy()->subMonths($back)->startOfMonth();

            return [
                'label' => $month->isoFormat('MMM'),
                'value' => (float) ($revenueByMonth[$month->format('Y-m')] ?? 0),
            ];
        });

        $statusCounts = (clone $orders)->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $topProducts = Product::where('store_id', $store->id)
            ->orderByDesc('sold_count')
            ->take(5)
            ->get(['id', 'name', 'sold_count', 'price']);

        return view('seller.dashboard', [
            'store' => $store,
            'revenue' => $revenue,
            'revenueThisMonth' => $revenueThisMonth,
            'itemsSold' => (int) $itemsSold,
            'totalOrders' => (clone $orders)->count(),
            'pendingOrders' => (clone $orders)->where('status', Order::WAITING_CONFIRMATION)->count(),
            'totalProducts' => Product::where('store_id', $store->id)->count(),
            'activeProducts' => Product::where('store_id', $store->id)->where('is_active', true)->count(),
            'chart' => $chart,
            'chartMax' => max(1, (float) $chart->max('value')),
            'statusCounts' => $statusCounts,
            'recentOrders' => (clone $orders)->with('user')->latest()->take(6)->get(),
            'topProducts' => $topProducts,
        ]);
    }
}
