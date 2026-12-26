<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Wishlist;
use App\Services\RecommendationService;
use App\Support\ChartData;

class DasborController extends Controller
{
    public function index(RecommendationService $recommendation)
    {
        $user = auth()->user();

        $stats = [
            'pesanan'      => Order::where('user_id', $user->id)->count(),
            'diproses'     => Order::where('user_id', $user->id)->whereIn('status', [Order::PROCESSING, Order::SHIPPED])->count(),
            'selesai'      => Order::where('user_id', $user->id)->where('status', Order::COMPLETED)->count(),
            'wishlist'     => Wishlist::where('user_id', $user->id)->count(),
        ];

        $statusDonut = ChartData::orderStatus(
            Order::where('user_id', $user->id)->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status')
        );

        $belanjaHarian      = ChartData::dailyOrders(Order::where('user_id', $user->id)->where('status', '!=', Order::CANCELLED));
        $totalBelanjaHarian = array_sum(array_column($belanjaHarian, 'value'));

        $orders = Order::where('user_id', $user->id)
            ->with(['items', 'bakulUser.bakulProfile'])
            ->latest()
            ->limit(4)
            ->get();

        $menungguBayar = Order::where('user_id', $user->id)
            ->where('status', Order::PENDING_PAYMENT)
            ->count();

        $totalTagihan = (float) Order::where('user_id', $user->id)
            ->where('status', Order::PENDING_PAYMENT)
            ->sum('total');

        $favorit = Wishlist::where('user_id', $user->id)
            ->with('product.images')
            ->latest()
            ->limit(4)
            ->get()
            ->pluck('product')
            ->filter();

        $rekomendasi = $favorit->isNotEmpty()
            ? $recommendation->forProduct($favorit->first(), 4)
            : Product::active()->inEtalase()->with('images')->inRandomOrder()->limit(4)->get();

        $notifications = $user->notifications()->latest()->limit(5)->get();

        return view('buyer.dasbor', compact(
            'stats',
            'orders',
            'menungguBayar',
            'totalTagihan',
            'rekomendasi',
            'notifications',
            'statusDonut',
            'belanjaHarian',
            'totalBelanjaHarian',
        ));
    }

    public function pending()
    {
        return view('buyer.menunggu');
    }
}
