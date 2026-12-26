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
            'setoran'   => Settlement::outstandingTotal(['bakul_user_id' => $user->id]),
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

        // Ringkasan per Mitra: stok, laku, sisa utang, dan jatuh tempo terdekat.
        $mitraSummary = Partnership::where('bakul_user_id', $user->id)
            ->where('status', 'active')
            ->with('umkmProfile')
            ->get()
            ->map(function (Partnership $p): array {
                $products = ResellerProduct::where('partnership_id', $p->id);

                $nextDue = Settlement::where('partnership_id', $p->id)
                    ->whereIn('status', ['open', 'partial', 'overdue'])
                    ->whereColumn('amount_due', '>', 'amount_paid')
                    ->min('due_date');

                return [
                    'partnership_id' => $p->id,
                    'mitra'          => $p->umkmProfile?->business_name ?? 'Mitra',
                    'slug'           => $p->umkmProfile?->slug,
                    'stock'          => (int) (clone $products)->sum('stock_available'),
                    'sold'           => (int) (clone $products)->sum('stock_sold'),
                    'due'            => Settlement::outstandingTotal(['partnership_id' => $p->id]),
                    'next_due'       => $nextDue,
                ];
            });

        return view('bakul.dasbor', compact(
            'profile',
            'stats',
            'pesananBaru',
            'konfirmasi',
            'kemitraan',
            'statusDonut',
            'omzetHarian',
            'totalOmzetHarian',
            'mitraSummary',
        ));
    }
}
