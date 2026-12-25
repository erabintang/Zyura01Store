<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Models\PriceOption;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Services\RestockService;
use Illuminate\Http\Request;

/**
 * Bakul meminta stok (restock) kepada Mitra yang menjadi pemasoknya.
 * Barang tidak dikirim sepihak oleh Mitra: Bakul yang mengajukan kebutuhan.
 */
class RestockController extends Controller
{
    public function __construct(private readonly RestockService $restock) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $requests = RestockRequest::query()
            ->where('requested_by', $user->id)
            ->with(['product.images', 'priceOption', 'partnership.umkmProfile', 'latestPayment', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('mitra'), fn ($q) => $q->whereHas('partnership.umkmProfile', fn ($u) => $u->where('slug', $request->mitra)))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $partnerships = Partnership::where('bakul_user_id', $user->id)
            ->where('status', 'active')
            ->with('umkmProfile')
            ->get();

        $due = $partnerships->mapWithKeys(fn (Partnership $p) => [$p->id => $this->restock->outstandingDue($p)]);

        return view('bakul.restock.index', compact('requests', 'partnerships', 'due'));
    }

    public function create(Request $request)
    {
        $partnerships = Partnership::where('bakul_user_id', $request->user()->id)
            ->where('status', 'active')
            ->with('umkmProfile')
            ->get();

        if ($partnerships->isEmpty()) {
            return redirect()->route('bakul.partnerships.index')
                ->with('error', 'Kamu belum punya kemitraan aktif. Ajukan kemitraan ke Mitra dulu.');
        }

        $items = Product::query()
            ->whereIn('umkm_profile_id', $partnerships->pluck('umkm_profile_id'))
            ->where('is_active', true)
            ->whereHas('priceOptions', fn ($q) => $q->where('is_active', true))
            ->with([
                'umkmProfile:id,business_name',
                'priceOptions' => fn ($q) => $q->where('is_active', true)->orderBy('sell_price'),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id'             => $p->id,
                'name'           => $p->name,
                'partnership_id' => $partnerships->firstWhere('umkm_profile_id', $p->umkm_profile_id)?->id,
                'mitra'          => $p->umkmProfile?->business_name,
                'cost'           => (float) $p->base_price,
                'stock_mitra'    => (int) $p->stock_mitra,
                'options'        => $p->priceOptions->map(fn (PriceOption $o) => [
                    'id'         => $o->id,
                    'label'      => $o->label,
                    'sell_price' => (float) $o->sell_price,
                ])->values()->all(),
            ])
            ->values();

        $due = $partnerships->mapWithKeys(fn (Partnership $p) => [$p->id => $this->restock->outstandingDue($p)]);

        return view('bakul.restock.create', compact('partnerships', 'items', 'due'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'partnership_id'  => ['required', 'exists:partnerships,id'],
            'product_id'      => ['required', 'exists:products,id'],
            'price_option_id' => ['nullable', 'exists:price_options,id'],
            'quantity'        => ['required', 'integer', 'min:1', 'max:100000'],
            'notes'           => ['nullable', 'string', 'max:300'],
        ]);

        $partnership = Partnership::with('umkmProfile')->findOrFail($data['partnership_id']);
        $product     = Product::findOrFail($data['product_id']);
        $option      = ! empty($data['price_option_id']) ? PriceOption::find($data['price_option_id']) : null;

        try {
            $this->restock->request(
                $partnership,
                $product,
                $option,
                (int) $data['quantity'],
                $data['notes'] ?? null,
                $request->user()
            );
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bakul.restock.index')
            ->with('success', 'Permintaan restock dikirim ke ' . $partnership->umkmProfile?->business_name . '. Stok masuk setelah Mitra menyetujui.');
    }

    public function pay(Request $request, RestockRequest $restockRequest)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'string', 'max:50'],
            'proof_file'     => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes'          => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $this->restock->pay(
                $restockRequest,
                $request->user(),
                $request->file('proof_file'),
                $data['payment_method'],
                $data['notes'] ?? null
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bukti pembayaran restock dikirim. Stok dikirim setelah Mitra memverifikasi.');
    }

    public function cancel(Request $request, RestockRequest $restockRequest)
    {
        try {
            $this->restock->cancel($restockRequest, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permintaan restock dibatalkan.');
    }
}
