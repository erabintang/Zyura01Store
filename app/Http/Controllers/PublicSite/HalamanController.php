<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\UmkmProfile;
use App\Services\PartnershipService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HalamanController extends Controller
{
    public function about()
    {
        return view('public.halaman.tentang');
    }

    public function howItWorks()
    {
        return view('public.halaman.cara-kerja');
    }

    public function terms()
    {
        return view('public.halaman.syarat');
    }

    public function joinBakul()
    {
        $mitra = UmkmProfile::where('status', 'active')
            ->withCount('products')
            ->orderBy('business_name')
            ->get();

        return view('public.halaman.gabung-bakul', compact('mitra'));
    }

    /**
     * Akun Pembeli yang sudah masuk mengajukan diri menjadi Bakul pada satu Mitra.
     * Peran berubah menjadi Bakul setelah Mitra menyetujui permohonan.
     */
    public function applyBakul(Request $request, PartnershipService $partnerships)
    {
        $user = $request->user();

        if (! $user->isPembeli()) {
            return back()->with('error', 'Pengajuan ini khusus akun Pembeli. Akun Bakul mengajukan lewat panel Bakul.');
        }

        $data = $request->validate([
            'umkm_profile_id' => ['required', 'integer', Rule::exists('umkm_profiles', 'id')->where('status', 'active')],
            'notes'           => ['nullable', 'string', 'max:300'],
        ]);

        $umkm = UmkmProfile::findOrFail($data['umkm_profile_id']);

        try {
            $partnerships->apply($user, $umkm, $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permohonan menjadi Bakul dikirim ke ' . $umkm->business_name . '. Setelah disetujui, akunmu bisa masuk sebagai Bakul atau Pembeli.');
    }
}
