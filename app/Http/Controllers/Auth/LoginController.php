<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(Request $request)
    {
        return view('auth.login', ['redirect' => $request->query('redirect')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login'    => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($data['login']);
        $user  = User::findByEmail($login) ?? User::query()
            ->where('username', mb_strtolower($login))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Email/username atau password salah.',
            ]);
        }

        // Admin Web punya halaman login sendiri dan tidak boleh masuk dari sini.
        if ($user->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'login' => 'Akun Admin Web masuk lewat halaman login admin.',
            ]);
        }

        if ($user->status === User::STATUS_SUSPENDED) {
            throw ValidationException::withMessages([
                'login' => 'Akun ditangguhkan. Hubungi admin ZYURA01 Store.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        // Pembeli yang juga Bakul memilih mau masuk sebagai apa.
        if ($user->hasBakulAccess() && ! $user->isMitra() && ! $user->isSuperAdmin()) {
            $request->session()->forget('active_role');

            return redirect()->route('role.choose')
                ->with('success', 'Pilih masuk sebagai Bakul Ingser atau Pembeli.');
        }

        $request->session()->put('active_role', $user->role);

        // Pengingat lembut bila profil wajib belum lengkap (tanpa notifikasi ganda).
        if (! app(\App\Services\ProfileService::class)->isComplete($user)) {
            app(\App\Services\NotificationService::class)->profileIncomplete($user);
        }

        // Terima tujuan relatif (/checkout) maupun URL absolut milik aplikasi ini.
        // Sebelumnya hanya URL absolut yang diterima sehingga ?redirect=/checkout dibuang.
        $target = trim((string) $request->input('redirect', ''));
        $isLocalPath    = $target !== '' && str_starts_with($target, '/') && ! str_starts_with($target, '//');
        $isSameHostUrl  = $target !== '' && str_starts_with($target, url('/'));

        if ($isLocalPath || $isSameHostUrl) {
            return redirect()->to($target)->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        }

        return redirect()->to(user_role_dashboard())->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Kamu sudah keluar.');
    }
}
