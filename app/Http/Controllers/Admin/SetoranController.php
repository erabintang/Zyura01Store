<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use Illuminate\Http\Request;

class SetoranController extends Controller
{
    public function index(Request $request)
    {
        $settlements = Settlement::query()
            ->with(['bakulUser.bakulProfile', 'umkmProfile'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('settlement_number', 'like', '%' . $request->q . '%'))
            ->when($request->filled('mitra'), fn ($q) => $q->where('umkm_profile_id', $request->mitra))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.setoran.index', [
            'settlements' => $settlements,
            'totalDue'    => (float) Settlement::whereIn('status', ['open', 'partial', 'overdue'])->sum('amount_due'),
            'totalPaid'   => (float) Settlement::sum('amount_paid'),
            'mitra'       => \App\Models\UmkmProfile::orderBy('business_name')->get(),
        ]);
    }
}
