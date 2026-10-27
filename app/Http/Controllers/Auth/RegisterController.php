<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct(private readonly TurnstileService $turnstile) {}

    public function create(): View
    {
        return view('auth.register', [
            'turnstileKey' => $this->turnstile->siteKey(),
            'turnstileEnabled' => $this->turnstile->enabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan login.',
            'phone.regex' => 'Nomor telepon harus diawali 08 atau 62 dan berisi angka.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'terms.accepted' => 'Anda harus menyetujui syarat & ketentuan.',
        ]);

        if (! $this->turnstile->enabled()) {
            $request->validate(['captcha' => ['accepted']], [
                'captcha.accepted' => 'Centang captcha "Saya bukan robot" terlebih dahulu.',
            ]);
        }

        if (! $this->turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            return back()->withInput()->withErrors(['captcha' => 'Verifikasi captcha gagal. Silakan coba lagi.']);
        }

        $user = DB::transaction(function () use ($validated): User {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => User::ROLE_CUSTOMER,
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard')
            ->with('status', 'Akun berhasil dibuat. Lengkapi profil dan alamat pengiriman Anda.');
    }
}
