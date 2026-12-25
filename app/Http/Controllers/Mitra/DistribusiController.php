<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use App\Models\Partnership;
use App\Models\PriceOption;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;

class DistribusiController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $distributions = Distribution::query()
            ->whereHas('partnership', fn ($q) => $q->where('umkm_profile_id', $umkm->id))
            ->with(['product', 'priceOption', 'partnership.bakulUser.bakulProfile'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%' . $request->q . '%')))
            ->when($request->filled('mitra_bakul'), fn ($q) => $q->whereHas('partnership', fn ($p) => $p->where('bakul_user_id', $request->mitra_bakul)))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('mitra.distribusi.index', [
            'distributions' => $distributions,
            'partnerships'  => $this->partnerships($umkm->id),
        ]);
    }

    public function create(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        return view('mitra.distribusi.form', [
            'partnerships' => $this->partnerships($umkm->id),
            'products'     => Product::where('umkm_profile_id', $umkm->id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'partnership_id'  => ['required', 'exists:partnerships,id'],
            'product_id'      => ['required', 'exists:products,id'],
            'price_option_id' => ['required', 'exists:price_options,id'],
            'quantity'        => ['required', 'integer', 'min:1', 'max:100000'],
            'notes'           => ['nullable', 'string', 'max:300'],
        ]);

        $umkm    = $request->user()->umkmProfile;
        $partnership = Partnership::findOrFail($data['partnership_id']);
        $product     = Product::findOrFail($data['product_id']);
        $priceOption = PriceOption::findOrFail($data['price_option_id']);

        abort_unless($partnership->umkm_profile_id === $umkm->id, 403);
        abort_unless($product->umkm_profile_id === $umkm->id, 403);
        abort_unless($priceOption->product_id === $product->id, 422);

        if (! $partnership->isActive()) {
            return back()->withInput()->with('error', 'Kemitraan belum aktif.');
        }

        try {
            $this->stock->distribute($partnership, $product, $priceOption, (int) $data['quantity'], $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.distributions.index')->with('success', 'Distribusi stok tercatat.');
    }

    public function priceOptions(Product $product)
    {
        abort_unless($product->umkm_profile_id === auth()->user()->umkmProfile?->id, 403);

        return response()->json([
            'options' => $product->priceOptions()
                ->where('is_active', true)
                ->orderBy('sell_price')
                ->get(['id', 'label', 'sell_price'])
                ->map(fn ($o) => [
                    'id'    => $o->id,
                    'label' => $o->label,
                    'price' => (float) $o->sell_price,
                    'price_label' => rupiah($o->sell_price),
                ]),
            'stock' => $product->stock_mitra,
        ]);
    }

    private function partnerships(int $umkmId)
    {
        return Partnership::where('umkm_profile_id', $umkmId)
            ->where('status', 'active')
            ->with('bakulUser.bakulProfile')
            ->get();
    }
}
