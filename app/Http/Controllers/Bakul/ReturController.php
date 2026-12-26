<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\ResellerProduct;
use App\Models\StockReturn;
use App\Services\StockService;
use Illuminate\Http\Request;

/**
 * Bakul mengajukan retur barang titip jual yang tidak laku/rusak ke Mitra.
 */
class ReturController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $returns = StockReturn::query()
            ->where('requested_by', $user->id)
            ->with(['product', 'partnership.umkmProfile'])
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $items = ResellerProduct::query()
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $user->id)->where('status', 'active'))
            ->with(['product', 'partnership.umkmProfile'])
            ->orderBy('id')
            ->get();

        return view('bakul.retur.index', compact('returns', 'items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reseller_product_id' => ['required', 'exists:reseller_products,id'],
            'quantity'            => ['required', 'integer', 'min:1', 'max:100000'],
            'reason'              => ['nullable', 'string', 'max:300'],
        ]);

        $rp = ResellerProduct::with(['partnership.umkmProfile', 'product'])->findOrFail($data['reseller_product_id']);

        try {
            $this->stock->requestReturn($request->user(), $rp, (int) $data['quantity'], $data['reason'] ?? null);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bakul.returns.index')
            ->with('success', 'Pengajuan retur dikirim ke ' . ($rp->partnership?->umkmProfile?->business_name ?? 'Mitra') . '. Stok kembali setelah Mitra menyetujui.');
    }
}
