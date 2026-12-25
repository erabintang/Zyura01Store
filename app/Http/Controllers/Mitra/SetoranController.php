<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use App\Models\SettlementPayment;
use App\Services\NotificationService;
use App\Services\SettlementService;
use Illuminate\Http\Request;

class SetoranController extends Controller
{
    public function __construct(
        private readonly SettlementService $settlements,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $settlements = Settlement::where('umkm_profile_id', $umkm->id)
            ->with(['bakulUser.bakulProfile', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('settlement_number', 'like', '%' . $request->q . '%'))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $totalPiutang = Settlement::where('umkm_profile_id', $umkm->id)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->sum('amount_due');

        return view('mitra.setoran.index', compact('settlements', 'totalPiutang'));
    }

    public function show(Request $request, Settlement $settlement)
    {
        abort_unless($settlement->umkm_profile_id === $request->user()->umkmProfile->id, 403);

        $settlement->load(['bakulUser.bakulProfile', 'details.order', 'payments']);

        return view('mitra.setoran.show', compact('settlement'));
    }

    public function verifyPayment(Request $request, Settlement $settlement, SettlementPayment $payment)
    {
        abort_unless($settlement->umkm_profile_id === $request->user()->umkmProfile->id, 403);
        abort_unless($payment->settlement_id === $settlement->id, 404);

        if ($payment->status !== 'pending') {
            return back()->with('error', 'Setoran ini sudah diproses.');
        }

        $this->settlements->verifyPayment($payment, $request->user());

        $this->notifications->settlementVerified($settlement->fresh(), (float) $payment->amount);

        return back()->with('success', 'Setoran diverifikasi. Sisa tagihan diperbarui otomatis.');
    }
}
