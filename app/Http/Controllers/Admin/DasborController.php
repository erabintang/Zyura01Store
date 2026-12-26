<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\PaymentConfirmation;
use App\Models\PlatformFeeTransaction;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\User;
use App\Support\ChartData;

class DasborController extends Controller
{
    public function index()
    {
        $stats = [
            'pembeli'     => User::where('role', User::ROLE_PEMBELI)->count(),
            'mitra'       => User::where('role', User::ROLE_MITRA)->count(),
            'bakul'       => User::where('role', User::ROLE_BAKUL)->count(),
            'produk'      => Product::count(),
            'pesanan'     => Order::count(),
            'pending'     => PaymentConfirmation::where('status', 'pending')->count(),
            'omzet'       => (float) Order::whereIn('status', [Order::PROCESSING, Order::SHIPPED, Order::COMPLETED])->sum('total'),
            'biaya'       => (float) PlatformFeeTransaction::sum('fee_amount'),
            'piutang'     => Settlement::outstandingTotal(),
        ];

        $statusDonut = ChartData::orderStatus(
            Order::selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status')
        );

        $peranDonut = [
            ['label' => 'Pembeli', 'value' => $stats['pembeli'], 'color' => '#F7941D'],
            ['label' => 'Bakul', 'value' => $stats['bakul'], 'color' => '#2F7BB5'],
            ['label' => 'Mitra UMKM', 'value' => $stats['mitra'], 'color' => '#6DA544'],
            ['label' => 'Admin Web', 'value' => User::where('role', User::ROLE_SUPER_ADMIN)->count(), 'color' => '#5A3419'],
        ];

        $omzetHarian      = ChartData::dailyOrders(Order::where('status', '!=', Order::CANCELLED));
        $totalOmzetHarian = array_sum(array_column($omzetHarian, 'value'));

        $submissions = PaymentConfirmation::with(['order.buyer', 'order.bakulUser.bakulProfile'])
            ->latest('submitted_at')
            ->limit(6)
            ->get();

        $menungguVerifikasi = Partnership::where('status', 'pending')
            ->with(['umkmProfile', 'bakulUser.bakulProfile'])
            ->latest()
            ->limit(5)
            ->get();

        $mitraTeratas = \App\Models\UmkmProfile::withCount('partnerships')
            ->addSelect(['piutang' => Settlement::selectRaw('COALESCE(SUM(amount_due - amount_paid), 0)')
                ->whereColumn('settlements.umkm_profile_id', 'umkm_profiles.id')
                ->whereIn('status', ['open', 'partial', 'overdue'])])
            ->orderByDesc('partnerships_count')
            ->limit(5)
            ->get();

        return view('admin.dasbor', compact(
            'stats',
            'submissions',
            'menungguVerifikasi',
            'mitraTeratas',
            'statusDonut',
            'peranDonut',
            'omzetHarian',
            'totalOmzetHarian',
        ));
    }
}
