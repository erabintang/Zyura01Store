<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BakulProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\PartnershipService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BakulController extends Controller
{
    public function __construct(private readonly PartnershipService $partnerships) {}

    public function index(Request $request)
    {
        $bakul = BakulProfile::query()
            ->with(['user', 'partnerships.umkmProfile'])
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->q;
                $w->where('store_name', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('email_hash', User::hashEmail($term)));
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $mitra = UmkmProfile::where('status', 'active')
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'city']);

        return view('admin.bakul.index', compact('bakul', 'mitra'));
    }

    /**
     * Verifikasi / tangguhkan akun Bakul (status user dan profil toko diselaraskan).
     */
    public function updateStatus(Request $request, User $user)
    {
        abort_unless($user->isBakul(), 404);

        $data = $request->validate([
            'status' => ['required', 'in:pending,active,suspended'],
        ]);

        $user->update(['status' => $data['status']]);

        $user->bakulProfile?->update([
            'status'      => $data['status'],
            'verified_at' => $data['status'] === 'active' ? now() : $user->bakulProfile?->verified_at,
        ]);

        return back()->with('success', 'Status Bakul diperbarui menjadi ' . $data['status'] . '.');
    }

    /**
     * Masukkan pendaftar Bakul mandiri ke Mitra yang dituju.
     * Kemitraan tetap berstatus pending sampai Mitra menyetujui.
     */
    public function attach(Request $request)
    {
        $data = $request->validate([
            'bakul_user_id'   => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_BAKUL)],
            'umkm_profile_id' => ['required', Rule::exists('umkm_profiles', 'id')->where('status', 'active')],
        ]);

        $bakul = User::findOrFail($data['bakul_user_id']);
        $umkm  = UmkmProfile::findOrFail($data['umkm_profile_id']);

        try {
            $this->partnerships->apply($bakul, $umkm, 'Dihubungkan oleh admin dari pendaftaran mandiri.');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Permohonan kemitraan {$bakul->name} ke {$umkm->business_name} dikirim. Mitra perlu menyetujui.");
    }
}
