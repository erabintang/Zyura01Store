<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ResellerProduct;
use App\Models\UmkmProfile;
use App\Services\RecommendationService;

class BerandaController extends Controller
{
    public function index(RecommendationService $recommendation)
    {
        // Pembeli melihat barang yang dijual Bakul, lengkap dengan toko penjual
        // dan Mitra asal produknya. Tidak ada harga dasar Mitra di halaman publik.
        $etalase = ResellerProduct::query()
            ->where('is_listed', true)
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->with(['product.images', 'product.category', 'product.umkmProfile', 'partnership.bakulUser.bakulProfile', 'priceOption'])
            ->latest()
            ->limit(8)
            ->get();

        $featured = $etalase->take(4);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $mitraList = UmkmProfile::query()
            ->where('status', 'active')
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->latest('verified_at')
            ->limit(6)
            ->get();

        $reels = \App\Models\Reel::query()
            ->where('is_active', true)
            ->whereHas('bakulProfile', fn ($q) => $q->where('status', 'active'))
            ->with(['bakulProfile', 'resellerProducts.product'])
            ->latest('id')
            ->limit(4)
            ->get();

        return view('public.beranda', compact('featured', 'etalase', 'categories', 'mitraList', 'reels'));
    }
}
