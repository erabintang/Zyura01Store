<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\PaymentConfirmation;
use App\Models\ResellerProduct;
use App\Models\Settlement;
use App\Support\ChartData;

class DasborController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $profile = $user->bakulProfile;

        $stats = [
            'etalase'   => ResellerProduct::whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $user->id)->where('status', 'active'))->where('is_listed', true)->count(),
            'stok'      => (int) ResellerProduct::whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $user->id)->where('status', 'active'))->sum('stock_available'),
            'pesanan'   => Order::where('bakul_user_id', $user->id)->count(),
            'perlu_verif' => PaymentConfirmation::whereHas('order', fn ($q) => $q->where('bakul_user_id', $user->id))->where('status', 'pending')->count(),
            'omzet'     => (float) Order::where('bakul_user_id', $user->id)->whereIn('status', [Order::PROCESSING, Order::SHIPPED, Order::COMPLETED])->sum('total'),
            'setoran'   => (float) Settlement::where('bakul_user_id', $user->id)->whereIn('status', ['open', 'partial', 'overdue'])->sum('amount_due'),
        ];

        $statusDonut = ChartData::orderStatus(
            Order::where('bakul_user_id', $user->id)->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status')
        );

        $omzetHarian      = ChartData::dailyOrders(Order::where('bakul_user_id', $user->id)->where('status', '!=', Order::CANCELLED));
        $totalOmzetHarian = array_sum(array_column($omzetHarian, 'value'));

        $pesananBaru = Order::where('bakul_user_id', $user->id)
            ->whereIn('status', [Order::PENDING_PAYMENT, Order::WAITING_CONFIRMATION])
            ->with(['buyer', 'items'])
            ->latest()
            ->limit(5)
            ->get();

        $konfirmasi = PaymentConfirmation::whereHas('order', fn ($q) => $q->where('bakul_user_id', $user->id))
            ->where('status', 'pending')
            ->with('order.buyer')
            ->latest()
            ->limit(5)
            ->get();

        $kemitraan = Partnership::where('bakul_user_id', $user->id)
            ->with('umkmProfile')
            ->whereIn('status', ['pending', 'approved', 'active'])
            ->get();

        return view('bakul.dasbor', compact(
            'profile',
            'stats',
            'pesananBaru',
            'konfirmasi',
            'kemitraan',
            'statusDonut',
            'omzetHarian',
            'totalOmzetHarian',
        ));
    }
}
