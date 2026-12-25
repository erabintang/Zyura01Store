<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BakulProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PartnershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran Bakul Ingser (/gabung-bakul) — bagian dari halaman Join Mitra.
 * Pendaftar langsung menjadi Bakul, lalu memilih Mitra yang dituju.
 */
class BakulRegisterController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly PartnershipService $partnerships,
    ) {}

    public function create()
    {
        $mitra = UmkmProfile::where('status', 'active')
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'city']);

        return view('auth.register-bakul', compact('mitra'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'store_name'      => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:150'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
            'phone'           => ['required', 'string', 'min:9', 'max:20'],
            'city'            => ['nullable', 'string', 'max:60'],
            'umkm_profile_id' => ['nullable', 'integer', Rule::exists('umkm_profiles', 'id')->where('status', 'active')],
        ]);

        if (User::emailExists($data['email'])) {
            throw ValidationException::withMessages(['email' => 'Email sudah terdaftar.']);
        }

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name'              => $data['name'],
                'email'             => $data['email'],
                'password'          => $data['password'],
                'role'              => User::ROLE_BAKUL,
                'phone'             => $data['phone'] ?? null,
                'status'            => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]);

            $slug = Str::slug($data['store_name']) ?: 'bakul';
            $base = $slug;
            $i = 2;

            while (BakulProfile::where('slug', $slug)->exists()) {
                $slug = $base . '-' . $i++;
            }

            $user->bakulProfile()->create([
                'store_name' => $data['store_name'],
                'slug'       => $slug,
                'city'       => $data['city'] ?? 'Kabupaten Brebes',
                'province'   => 'Jawa Tengah',
                'phone'      => $data['phone'] ?? null,
                'status'     => 'pending',
            ]);

            return $user;
        });

        if (! empty($data['umkm_profile_id'])) {
            $umkm = UmkmProfile::find($data['umkm_profile_id']);

            if ($umkm) {
                try {
                    $this->partnerships->apply($user, $umkm, 'Pendaftaran Bakul lewat halaman Gabung Bakul.');
                } catch (\DomainException) {
                    // Kemitraan sudah ada — akun tetap dibuat.
                }
            }
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_role', User::ROLE_BAKUL);

        $this->notifications->accountCreated($user);
        $this->notifications->profileIncomplete($user);

        return redirect()->route('bakul.dashboard')
            ->with('success', 'Akun Bakul dibuat. Pilih Mitra lalu tunggu persetujuan kemitraan.');
    }
}
