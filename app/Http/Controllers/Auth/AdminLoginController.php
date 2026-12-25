<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Login khusus Admin Web (/admin/masuk).
 *
 * Halaman ini sengaja terpisah dari login Mitra/Bakul/Pembeli dan tidak
 * menyediakan tombol Google. Hanya akun berperan super_admin yang diterima.
 */
class AdminLoginController extends Controller
{
    public function create()
    {
        return view('auth.admin-login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $user = User::findByEmail(trim($data['email']));

        if (! $user || ! $user->isSuperAdmin() || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password admin salah.',
            ]);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'email' => 'Akun admin tidak aktif. Hubungi pemilik platform.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('active_role', User::ROLE_SUPER_ADMIN);

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang, Admin Web.');
    }
}
