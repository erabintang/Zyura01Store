<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\StockReturn;
use App\Services\StockService;
use Illuminate\Http\Request;

/**
 * Mitra meninjau retur barang titip jual dari Bakul.
 * Menyetujui = stok masuk kembali ke gudang Mitra.
 */
class ReturController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;
        abort_unless($umkm, 403, 'Profil Mitra belum tersedia.');

        $returns = StockReturn::query()
            ->whereHas('partnership', fn ($q) => $q->where('umkm_profile_id', $umkm->id))
            ->with(['product', 'resellerProduct', 'partnership.bakulUser.bakulProfile', 'requester'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('mitra.retur.index', compact('returns'));
    }

    public function approve(Request $request, StockReturn $stockReturn)
    {
        try {
            $this->stock->approveReturn($stockReturn, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Retur disetujui. Stok sudah kembali ke gudang Mitra.');
    }

    public function reject(Request $request, StockReturn $stockReturn)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        try {
            $this->stock->rejectReturn($stockReturn, $request->user(), $data['reason'] ?? '');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan retur ditolak.');
    }
}
