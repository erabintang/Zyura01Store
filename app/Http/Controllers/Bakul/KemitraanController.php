<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Models\UmkmProfile;
use App\Services\PartnershipService;
use Illuminate\Http\Request;

class KemitraanController extends Controller
{
    public function __construct(private readonly PartnershipService $partnerships) {}

    public function index(Request $request)
    {
        $partnerships = Partnership::where('bakul_user_id', $request->user()->id)
            ->with(['umkmProfile', 'currentAgreement'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('bakul.kemitraan.index', [
            'partnerships' => $partnerships,
            'statuses'     => config('zyura.partnership_status'),
        ]);
    }

    public function create(Request $request)
    {
        $mitra = UmkmProfile::where('status', 'active')
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->when($request->filled('q'), fn ($q) => $q->where('business_name', 'like', '%' . $request->q . '%'))
            ->orderBy('business_name')
            ->paginate(config('zyura.pagination.compact'))
            ->withQueryString();

        $existing = Partnership::where('bakul_user_id', $request->user()->id)
            ->whereNotIn('status', ['rejected', 'terminated'])
            ->pluck('status', 'umkm_profile_id');

        return view('bakul.kemitraan.create', compact('mitra', 'existing'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'umkm_profile_id' => ['required', 'exists:umkm_profiles,id'],
            'notes'           => ['nullable', 'string', 'max:300'],
        ]);

        $umkm = UmkmProfile::findOrFail($data['umkm_profile_id']);

        try {
            $partnership = $this->partnerships->apply($request->user(), $umkm, $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bakul.partnerships.show', $partnership)
            ->with('success', 'Permohonan kemitraan dikirim ke Mitra.');
    }

    public function show(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);

        $partnership->load(['umkmProfile.user', 'agreements', 'resellerProducts.product', 'settlements']);

        return view('bakul.kemitraan.show', compact('partnership'));
    }

    public function agreement(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);

        $partnership->load(['umkmProfile', 'currentAgreement']);

        if (! $partnership->isApproved() && ! $partnership->isActive()) {
            return redirect()->route('bakul.partnerships.show', $partnership)
                ->with('error', 'Perjanjian dapat ditandatangani setelah Mitra menyetujui permohonan.');
        }

        return view('bakul.kemitraan.perjanjian', compact('partnership'));
    }

    public function signAgreement(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);
        $request->validate(['setuju' => ['accepted']]);

        try {
            $this->partnerships->signAgreement($partnership, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bakul.etalase.index')->with('success', 'Kemitraan aktif! Pilih opsi harga dan buka etalase.');
    }

    private function authorizePartnership(Request $request, Partnership $partnership): void
    {
        abort_unless($partnership->bakul_user_id === $request->user()->id, 403);
    }
}
