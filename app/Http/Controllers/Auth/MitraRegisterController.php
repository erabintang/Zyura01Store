<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran Mitra UMKM (/mitra/daftar) — terpisah dari pendaftaran Pembeli.
 * Profil usaha berstatus pending sampai diverifikasi Admin Web.
 */
class MitraRegisterController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function create()
    {
        return view('auth.register-mitra');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'business_name' => ['required', 'string', 'max:120'],
            'email'         => ['required', 'email', 'max:150'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'phone'         => ['required', 'string', 'min:9', 'max:20'],
            'city'          => ['nullable', 'string', 'max:60'],
            'address'       => ['nullable', 'string', 'max:300'],
        ]);

        if (User::emailExists($data['email'])) {
            throw ValidationException::withMessages(['email' => 'Email sudah terdaftar.']);
        }

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name'              => $data['name'],
                'email'             => $data['email'],
                'password'          => $data['password'],
                'role'              => User::ROLE_MITRA,
                'phone'             => $data['phone'] ?? null,
                'status'            => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]);

            $user->umkmProfile()->create([
                'business_name' => $data['business_name'],
                'city'          => $data['city'] ?? 'Kabupaten Brebes',
                'province'      => 'Jawa Tengah',
                'phone'         => $data['phone'] ?? null,
                'address'       => $data['address'] ?? null,
                'status'        => 'pending',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_role', User::ROLE_MITRA);

        $this->notifications->accountCreated($user);
        $this->notifications->profileIncomplete($user);

        return redirect()->route('mitra.dashboard')
            ->with('success', 'Akun Mitra dibuat. Profil usaha menunggu verifikasi Admin Web.');
    }
}
