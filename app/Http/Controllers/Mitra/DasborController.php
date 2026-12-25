<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\Product;
use App\Models\Settlement;
use App\Support\ChartData;

class DasborController extends Controller
{
    public function index()
    {
        $umkm = auth()->user()->umkmProfile;

        abort_unless($umkm, 403, 'Profil Mitra belum lengkap.');

        $stats = [
            'produk'      => Product::where('umkm_profile_id', $umkm->id)->count(),
            'bakul_aktif' => Partnership::where('umkm_profile_id', $umkm->id)->where('status', 'active')->count(),
            'menunggu'    => Partnership::where('umkm_profile_id', $umkm->id)->where('status', 'pending')->count(),
            'pesanan'     => Order::where('umkm_profile_id', $umkm->id)->count(),
            'omzet'       => (float) Order::where('umkm_profile_id', $umkm->id)->whereIn('status', [Order::PROCESSING, Order::SHIPPED, Order::COMPLETED])->sum('total'),
            'piutang'     => (float) Settlement::where('umkm_profile_id', $umkm->id)->whereIn('status', ['open', 'partial', 'overdue'])->sum('amount_due'),
        ];

        $statusDonut = ChartData::orderStatus(
            Order::where('umkm_profile_id', $umkm->id)->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status')
        );

        $omzetHarian      = ChartData::dailyOrders(Order::where('umkm_profile_id', $umkm->id)->where('status', '!=', Order::CANCELLED));
        $totalOmzetHarian = array_sum(array_column($omzetHarian, 'value'));

        $permohonan = Partnership::where('umkm_profile_id', $umkm->id)
            ->where('status', 'pending')
            ->with('bakulUser.bakulProfile')
            ->latest()
            ->limit(5)
            ->get();

        $stokRendah = Product::where('umkm_profile_id', $umkm->id)
            ->where('is_active', true)
            ->where('stock_mitra', '<=', 10)
            ->orderBy('stock_mitra')
            ->limit(5)
            ->get();

        $pesananTerbaru = Order::where('umkm_profile_id', $umkm->id)
            ->with(['buyer', 'bakulUser.bakulProfile'])
            ->latest()
            ->limit(5)
            ->get();

        $distribusiTerakhir = Distribution::whereHas('partnership', fn ($q) => $q->where('umkm_profile_id', $umkm->id))
            ->with(['product', 'partnership.bakulUser.bakulProfile'])
            ->latest()
            ->limit(5)
            ->get();

        return view('mitra.dasbor', compact(
            'umkm',
            'stats',
            'permohonan',
            'stokRendah',
            'pesananTerbaru',
            'distribusiTerakhir',
            'statusDonut',
            'omzetHarian',
            'totalOmzetHarian',
        ));
    }
}
