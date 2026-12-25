<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran Pembeli biasa (/daftar).
 * Akun Mitra dan Bakul punya halaman pendaftaran sendiri.
 */
class RegisterController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone'    => ['nullable', 'string', 'max:20'],
        ]);

        if (User::emailExists($data['email'])) {
            throw ValidationException::withMessages(['email' => 'Email sudah terdaftar.']);
        }

        $user = User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => $data['password'],
            'role'              => User::ROLE_PEMBELI,
            'phone'             => $data['phone'] ?? null,
            'status'            => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_role', User::ROLE_PEMBELI);

        $this->notifications->accountCreated($user);
        $this->notifications->profileIncomplete($user);

        return redirect()->route('buyer.dashboard')
            ->with('success', 'Selamat datang di ZYURA01 Store!');
    }
}
