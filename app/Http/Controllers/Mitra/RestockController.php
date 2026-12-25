<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Models\RestockRequest;
use App\Models\Settlement;
use App\Services\RestockService;
use Illuminate\Http\Request;

/**
 * Mitra meninjau permintaan restock dari Bakul-nya sendiri.
 * Menyetujui = stok langsung dikirim (stok Mitra → stok Bakul).
 */
class RestockController extends Controller
{
    public function __construct(private readonly RestockService $restock) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;
        abort_unless($umkm, 403, 'Profil Mitra belum tersedia.');

        $requests = RestockRequest::query()
            ->whereHas('partnership', fn ($q) => $q->where('umkm_profile_id', $umkm->id))
            ->with(['product.images', 'priceOption', 'partnership.bakulUser.bakulProfile', 'latestPayment', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('bakul'), fn ($q) => $q->whereHas('partnership', fn ($p) => $p->where('bakul_user_id', $request->bakul)))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%' . $request->q . '%')))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $partnerships = Partnership::where('umkm_profile_id', $umkm->id)
            ->where('status', 'active')
            ->with('bakulUser.bakulProfile')
            ->get();

        // Sisa setoran tiap Bakul, supaya Mitra bisa menilai sebelum menambah stok.
        $due = Settlement::where('umkm_profile_id', $umkm->id)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->selectRaw('partnership_id, COALESCE(SUM(amount_due - amount_paid), 0) as due')
            ->groupBy('partnership_id')
            ->pluck('due', 'partnership_id');

        return view('mitra.restock.index', compact('requests', 'partnerships', 'due'));
    }

    public function approve(Request $request, RestockRequest $restockRequest)
    {
        try {
            $this->restock->approve($restockRequest, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Restock disetujui. Stok sudah dikirim ke etalase Bakul.');
    }

    public function verifyPayment(Request $request, RestockRequest $restockRequest, \App\Models\RestockPayment $payment)
    {
        abort_unless($payment->restock_request_id === $restockRequest->id, 404);

        try {
            $this->restock->verifyPayment($payment, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran terverifikasi. Stok sudah dikirim ke etalase Bakul.');
    }

    public function rejectPayment(Request $request, RestockRequest $restockRequest, \App\Models\RestockPayment $payment)
    {
        abort_unless($payment->restock_request_id === $restockRequest->id, 404);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        try {
            $this->restock->rejectPayment($payment, $request->user(), $data['reason'] ?? '');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bukti pembayaran restock ditolak.');
    }

    public function reject(Request $request, RestockRequest $restockRequest)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $this->restock->reject($restockRequest, $request->user(), $data['reason'] ?? '');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permintaan restock ditolak.');
    }
}
