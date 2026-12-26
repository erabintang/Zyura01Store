<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\OfflineSale;
use App\Models\ResellerProduct;
use App\Services\OfflineSaleService;
use Illuminate\Http\Request;

/**
 * Catat penjualan WhatsApp / tunai dari ponsel.
 * Stok etalase berkurang dan kewajiban harga dasar ke Mitra ikut tercatat.
 */
class PenjualanLuarController extends Controller
{
    public function __construct(private readonly OfflineSaleService $sales) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $sales = OfflineSale::query()
            ->where('bakul_user_id', $user->id)
            ->with(['product', 'umkmProfile'])
            ->latest('sold_at')
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $items = ResellerProduct::query()
            ->where('stock_available', '>', 0)
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $user->id)->where('status', 'active'))
            ->with(['product', 'priceOption', 'partnership.umkmProfile'])
            ->orderBy('id')
            ->get();

        $totalSale = (float) OfflineSale::where('bakul_user_id', $user->id)->sum('total_sale');
        $totalDue  = (float) OfflineSale::where('bakul_user_id', $user->id)->sum('total_base');

        return view('bakul.penjualan-luar.index', compact('sales', 'items', 'totalSale', 'totalDue'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reseller_product_id' => ['required', 'exists:reseller_products,id'],
            'quantity'            => ['required', 'integer', 'min:1', 'max:100000'],
            'sell_price'          => ['required', 'numeric', 'min:1', 'max:100000000'],
            'channel'             => ['nullable', 'in:whatsapp,tunai,lainnya'],
            'buyer_name'          => ['nullable', 'string', 'max:120'],
            'notes'               => ['nullable', 'string', 'max:300'],
            'sold_at'             => ['nullable', 'date'],
        ]);

        $rp = ResellerProduct::with(['partnership.umkmProfile', 'product'])->findOrFail($data['reseller_product_id']);

        try {
            $this->sales->record(
                $request->user(),
                $rp,
                (int) $data['quantity'],
                (float) $data['sell_price'],
                $data['channel'] ?? 'whatsapp',
                $data['buyer_name'] ?? null,
                $data['notes'] ?? null,
                $data['sold_at'] ?? null
            );
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bakul.offline-sales.index')
            ->with('success', 'Penjualan luar website dicatat. Stok berkurang dan kewajiban setoran ke Mitra bertambah.');
    }
}
