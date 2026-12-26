<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\BakulProfile;
use App\Models\Partnership;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\UmkmProfile;
use App\Services\PartnershipService;
use Illuminate\Http\Request;

class TokoController extends Controller
{
    public function mitra(Request $request, UmkmProfile $umkm)
    {
        abort_unless($umkm->status === 'active', 404);

        $umkm->load('region');

        $products = Product::query()
            ->active()
            ->where('umkm_profile_id', $umkm->id)
            ->with(['images', 'category'])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->latest()
            ->paginate(config('zyura.pagination.public'))
            ->withQueryString();

        $bakulAktif = $umkm->partnerships()
            ->where('status', 'active')
            ->with('bakulUser.bakulProfile')
            ->get();

        // Rekening & barcode pembayaran ditampilkan di profil publik penjual.
        $banks     = $umkm->user?->bankAccounts()->orderByDesc('is_primary')->get() ?? collect();
        $qrisImage = $umkm->qris_image;

        // Status pengajuan menjadi Bakul milik pengguna yang sedang masuk (bila ada).
        $pengajuan = auth()->check()
            ? Partnership::where('umkm_profile_id', $umkm->id)
                ->where('bakul_user_id', auth()->id())
                ->whereNotIn('status', ['rejected', 'terminated'])
                ->latest()
                ->first()
            : null;

        return view('public.toko.mitra', compact('umkm', 'products', 'bakulAktif', 'pengajuan', 'banks', 'qrisImage'));
    }

    /**
     * Pembeli mengajukan diri menjadi Bakul Ingser pada Mitra ini.
     * Akun tetap Pembeli sampai Mitra menyetujui permohonan.
     */
    public function applyBakul(Request $request, UmkmProfile $umkm, PartnershipService $partnerships)
    {
        abort_unless($umkm->status === 'active', 404);

        $user = $request->user();

        if (! $user->isPembeli()) {
            return back()->with('error', 'Pengajuan ini khusus akun Pembeli. Akun Bakul mengajukan lewat panel Bakul.');
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $partnerships->apply($user, $umkm, $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permohonan menjadi Bakul dikirim ke ' . $umkm->business_name . '. Kamu tetap bisa berbelanja sambil menunggu keputusan Mitra.');
    }

    public function bakul(Request $request, BakulProfile $bakul)
    {
        abort_unless($bakul->status === 'active', 404);

        $bakul->load('region');

        $etalase = ResellerProduct::query()
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active')->where('bakul_user_id', $bakul->user_id))
            ->where('is_listed', true)
            ->where('stock_available', '>', 0)
            ->with(['product.images', 'product.category', 'product.umkmProfile', 'priceOption', 'partnership'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%' . $request->q . '%')))
            ->latest()
            ->paginate(config('zyura.pagination.public'))
            ->withQueryString();

        // Rekening & barcode pembayaran ditampilkan di profil publik Bakul.
        $banks     = $bakul->user?->bankAccounts()->orderByDesc('is_primary')->get() ?? collect();
        $qrisImage = $bakul->qris_image;

        $reels = \App\Models\Reel::query()
            ->where('bakul_profile_id', $bakul->id)
            ->where('is_active', true)
            ->with(['resellerProducts.product'])
            ->latest('id')
            ->limit(4)
            ->get();

        return view('public.toko.bakul', compact('bakul', 'etalase', 'banks', 'qrisImage', 'reels'));
    }
}
