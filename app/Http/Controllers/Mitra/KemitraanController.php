<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PartnershipService;
use Illuminate\Http\Request;

class KemitraanController extends Controller
{
    public function __construct(
        private readonly PartnershipService $partnerships,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $partnerships = Partnership::where('umkm_profile_id', $umkm->id)
            ->with(['bakulUser.bakulProfile', 'currentAgreement'])
            ->withCount('resellerProducts')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = trim((string) $request->q);

                $q->whereHas('bakulUser', function ($u) use ($term): void {
                    $u->where('name', 'like', '%' . $term . '%');

                    // Email disimpan terenkripsi; pencarian memakai hash-nya.
                    if (str_contains($term, '@')) {
                        $u->orWhere('email_hash', User::hashEmail($term));
                    }
                });
            })
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('mitra.kemitraan.index', [
            'partnerships' => $partnerships,
            'statuses'     => config('zyura.partnership_status'),
        ]);
    }

    public function show(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);

        $partnership->load(['bakulUser.bakulProfile', 'agreements', 'distributions.product', 'resellerProducts.product', 'settlements']);

        return view('mitra.kemitraan.show', compact('partnership'));
    }

    public function approve(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);

        $data = $request->validate([
            'store_name' => ['nullable', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:150', function ($attribute, $value, $fail) use ($partnership): void {
                if ($value && User::emailExists($value, $partnership->bakul_user_id)) {
                    $fail('Email sudah dipakai akun lain.');
                }
            }],
        ]);

        try {
            $this->partnerships->approve(
                $partnership,
                $request->user()->umkmProfile,
                $data['store_name'] ?? null,
                $data['email'] ?? null,
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $partnership->fresh()->bakulUser?->isBakul()
            ? 'Kemitraan disetujui. Menunggu Bakul menyetujui perjanjian.'
            : 'Permohonan disetujui. Akun pembeli kini menjadi Bakul Ingser dan menunggu tanda tangan perjanjian.';

        return back()->with('success', $message);
    }

    public function reject(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        $this->partnerships->reject($partnership, $request->user()->umkmProfile, $data['reason']);
        $this->notifications->partnershipRejected($partnership->fresh(), $data['reason']);

        return back()->with('success', 'Permohonan kemitraan ditolak.');
    }

    /**
     * Mitra mengeluarkan Bakul; akun tanpa kemitraan lain kembali jadi Pembeli.
     */
    public function terminate(Request $request, Partnership $partnership)
    {
        $this->authorizePartnership($request, $partnership);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        try {
            $this->partnerships->terminate(
                $partnership,
                $request->user()->umkmProfile,
                $data['reason'] ?? '',
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bakul dikeluarkan. Bila tidak punya kemitraan lain, akunnya kembali menjadi Pembeli.');
    }

    public function invite(Request $request)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:150', function ($attribute, $value, $fail): void {
                if (User::emailExists($value)) {
                    $fail('Email sudah terdaftar.');
                }
            }],
            'store_name' => ['required', 'string', 'max:100'],
            'phone'      => ['nullable', 'string', 'max:20'],
        ]);

        $result = $this->partnerships->inviteBakul(
            $request->user()->umkmProfile,
            $data['name'],
            $data['email'],
            $data['store_name'],
        );

        $result['user']->update(['phone' => $data['phone'] ?? null]);

        $this->notifications->email(
            $result['user'],
            'bakul_invited',
            'Akun Bakul Ingser kamu dibuat',
            'Selamat! Kamu diundang menjadi Bakul Ingser',
            [
                "Mitra {$request->user()->umkmProfile->business_name} membuatkan akun Bakul untukmu.",
                'Password sementara: ' . $result['password'],
                'Segera masuk, ubah password di halaman Profil, lalu baca dan setujui perjanjian kemitraan agar toko bisa berjualan.',
            ],
            [
                ['label' => 'Email', 'value' => $data['email']],
                ['label' => 'Toko', 'value' => $data['store_name']],
            ],
            route('login'),
            'Masuk ke ZYURA01'
        );

        return back()->with('success', "Akun Bakul dibuat. Password sementara dikirim ke {$data['email']}.");
    }

    private function authorizePartnership(Request $request, Partnership $partnership): void
    {
        abort_unless($partnership->umkm_profile_id === $request->user()->umkmProfile?->id, 403);
    }
}
