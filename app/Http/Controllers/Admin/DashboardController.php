<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();

        // Pendapatan GMV hanya dari pesanan berbayar (bukan pending/batal).
        $gmv = Order::whereIn('status', [
            Order::WAITING_CONFIRMATION, Order::PACKING, Order::SHIPPED, Order::COMPLETED,
        ])->sum('total');

        // Dikelompokkan di PHP agar tidak bergantung pada fungsi tanggal
        // khusus MySQL (date_format) — tetap jalan di SQLite/PostgreSQL.
        $revenueByMonth = Order::whereIn('status', [
            Order::WAITING_CONFIRMATION, Order::PACKING, Order::SHIPPED, Order::COMPLETED,
        ])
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

        $statusCounts = Order::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalSellers' => User::where('role', User::ROLE_SELLER)->count(),
            'totalStores' => Store::count(),
            'pendingStores' => Store::where('status', 'pending')->count(),
            'totalProducts' => Product::count(),
            'activeProducts' => Product::where('is_active', true)->count(),
            'totalOrders' => Order::count(),
            'gmv' => (float) $gmv,
            'chart' => $chart,
            'chartMax' => max(1, (float) $chart->max('value')),
            'statusCounts' => $statusCounts,
            'recentOrders' => Order::with(['user', 'store'])->latest()->take(8)->get(),
            'pendingStoreList' => Store::with('user')->where('status', 'pending')->latest()->take(5)->get(),
        ]);
    }
}
