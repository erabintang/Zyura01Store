<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\PriceOption;
use App\Models\ResellerProduct;
use Illuminate\Http\Request;

class EtalaseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $items = ResellerProduct::query()
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $user->id)->where('status', 'active'))
            ->with(['product.images', 'product.category', 'product.umkmProfile', 'priceOption', 'partnership.umkmProfile'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%' . $request->q . '%')))
            ->when($request->get('status') === 'tampil', fn ($q) => $q->where('is_listed', true))
            ->when($request->get('status') === 'sembunyi', fn ($q) => $q->where('is_listed', false))
            ->when($request->filled('mitra'), fn ($q) => $q->whereHas('partnership.umkmProfile', fn ($p) => $p->where('slug', $request->mitra)))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('bakul.etalase.index', [
            'items'  => $items,
            'mitra'  => $user->bakulProfile?->activePartnerships()->with('umkmProfile')->get() ?? collect(),
        ]);
    }

    public function toggle(Request $request, ResellerProduct $resellerProduct)
    {
        $this->authorizeItem($request, $resellerProduct);

        if (! $resellerProduct->is_listed && $resellerProduct->stock_available < 1) {
            return back()->with('error', 'Stok masih kosong. Ajukan restock ke Mitra dulu.');
        }

        $resellerProduct->update(['is_listed' => ! $resellerProduct->is_listed]);

        return back()->with('success', $resellerProduct->is_listed ? 'Produk tampil di etalase.' : 'Produk disembunyikan dari etalase.');
    }

    public function updatePrice(Request $request, ResellerProduct $resellerProduct)
    {
        $this->authorizeItem($request, $resellerProduct);

        $data = $request->validate(['price_option_id' => ['required', 'exists:price_options,id']]);

        $option = PriceOption::findOrFail($data['price_option_id']);

        if ($option->product_id !== $resellerProduct->product_id || ! $option->isValid()) {
            return back()->with('error', 'Opsi harga tidak valid untuk produk ini.');
        }

        $resellerProduct->update(['price_option_id' => $option->id]);

        return back()->with('success', 'Opsi harga diperbarui menjadi ' . rupiah($option->sell_price) . '.');
    }

    /**
     * Bahan "buat status WA": foto, harga, dan teks siap dibagikan atau disalin
     * tanpa WhatsApp Business API.
     */
    public function waStatus(Request $request, ResellerProduct $resellerProduct)
    {
        $this->authorizeItem($request, $resellerProduct);

        $resellerProduct->load(['product.images', 'product.category', 'priceOption', 'partnership.umkmProfile']);

        $product = $resellerProduct->product;
        $store   = $request->user()->bakulProfile?->store_name ?? $request->user()->name;
        $price   = $resellerProduct->sellPrice();
        $url     = route('catalog.show', $product?->slug);

        $caption = implode("\n", array_filter([
            ($product?->name ?? 'Produk UMKM') . ' tersedia di ' . $store . '!',
            'Harga: ' . rupiah($price),
            'Stok: ' . $resellerProduct->stock_available . ' pcs',
            $product?->short_description ?: null,
            'Pesan sekarang: ' . $url,
            '#UMKMBrebes #ZYURA01Store',
        ]));

        return view('bakul.etalase.wa', [
            'item'      => $resellerProduct,
            'product'   => $product,
            'store'     => $store,
            'imageUrl'  => $product?->imageUrl() ?? asset('assets/img/product-default.svg'),
            'caption'   => $caption,
            'shareUrl'  => 'https://wa.me/?text=' . rawurlencode($caption),
        ]);
    }

    private function authorizeItem(Request $request, ResellerProduct $resellerProduct): void
    {
        abort_unless($resellerProduct->partnership?->bakul_user_id === $request->user()->id, 403);
    }
}
