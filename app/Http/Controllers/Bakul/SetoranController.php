<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use App\Services\SettlementService;
use Illuminate\Http\Request;

class SetoranController extends Controller
{
    public function __construct(private readonly SettlementService $settlements) {}

    public function index(Request $request)
    {
        $settlements = Settlement::where('bakul_user_id', $request->user()->id)
            ->with(['umkmProfile', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('settlement_number', 'like', '%' . $request->q . '%'))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $total = Settlement::where('bakul_user_id', $request->user()->id)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->sum('amount_due');

        return view('bakul.setoran.index', compact('settlements', 'total'));
    }

    public function show(Request $request, Settlement $settlement)
    {
        abort_unless($settlement->bakul_user_id === $request->user()->id, 403);

        $settlement->load(['umkmProfile', 'details.order', 'payments']);

        return view('bakul.setoran.show', compact('settlement'));
    }

    public function pay(Request $request, Settlement $settlement)
    {
        abort_unless($settlement->bakul_user_id === $request->user()->id, 403);

        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:1', 'max:' . $settlement->remainingBalance()],
            'payment_method' => ['required', 'string', 'max:50'],
            'proof_file'     => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes'          => ['nullable', 'string', 'max:300'],
        ]);

        $this->settlements->submitPayment(
            $settlement,
            $request->user(),
            (float) $data['amount'],
            $request->file('proof_file'),
            $data['payment_method'],
            $data['notes'] ?? null
        );

        return back()->with('success', 'Bukti setoran dikirim. Menunggu verifikasi Mitra.');
    }
}
