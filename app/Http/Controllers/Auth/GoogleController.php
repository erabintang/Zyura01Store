<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BakulProfile;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Login Google hanya untuk Mitra UMKM, Bakul Ingser, dan Pembeli.
 * Admin Web tidak boleh masuk lewat Google (memakai /admin/masuk).
 */
class GoogleController extends Controller
{
    /** Peran yang boleh memakai login Google. */
    private const GOOGLE_ROLES = [User::ROLE_PEMBELI, User::ROLE_BAKUL, User::ROLE_MITRA];

    public function redirect(Request $request)
    {
        $role = (string) $request->query('role', User::ROLE_PEMBELI);

        if (! in_array($role, self::GOOGLE_ROLES, true)) {
            $role = User::ROLE_PEMBELI;
        }

        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')
                ->with('error', 'Login Google belum diaktifkan admin. Silakan masuk dengan email dan password.');
        }

        $request->session()->put('google_role', $role);

        return Socialite::driver('google')
            ->redirectUrl($this->dynamicRedirectUrl())
            ->redirect();
    }

    public function callback(Request $request)
    {
        // Google mengirim ?error=... ketika pengguna membatalkan atau konfigurasi OAuth
        // (redirect URI / consent screen) bermasalah. Tangani sebelum Socialite.
        $providerError = $request->query('error');

        if (! blank($providerError)) {
            $description = (string) $request->query('error_description', '');

            Log::warning('Google login ditolak provider.', [
                'error' => $providerError,
                'error_description' => $description,
            ]);

            $message = match ($providerError) {
                'access_denied' => 'Login dibatalkan. Anda menekan tombol batal atau akun Google tidak diizinkan.',
                'invalid_request', 'unauthorized_client' => 'Login Google belum dikonfigurasi dengan benar di server.',
                default => 'Gagal masuk dengan Google ('.$providerError.').',
            };

            return redirect()->route('login')->with('error', $message);
        }

        $role = (string) $request->session()->pull('google_role', User::ROLE_PEMBELI);

        if (! in_array($role, self::GOOGLE_ROLES, true)) {
            $role = User::ROLE_PEMBELI;
        }

        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl($this->dynamicRedirectUrl())
                ->user();
        } catch (\Throwable $e) {
            Log::warning('Google login failed.', [
                'exception' => get_class($e),
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
                'file' => basename($e->getFile()).':'.$e->getLine(),
                'has_code' => (bool) $request->query('code'),
                'has_state_param' => (bool) $request->query('state'),
                'state_mismatch' => $e instanceof InvalidStateException,
                'session_has_state' => $request->session()->has('state'),
                'request_host' => $request->getHost(),
            ], ['exception' => $e]);

            $message = $e instanceof InvalidStateException
                ? 'Sesi login Google kedaluwarsa atau tidak cocok. Silakan coba lagi dari halaman login.'
                : 'Gagal masuk dengan Google. Silakan coba lagi.';

            return redirect()->route('login')->with('error', $message);
        }

        $email = $googleUser->getEmail();

        if (! $email) {
            return redirect()->route('login')
                ->with('error', 'Akun Google tidak membagikan email. Gunakan email dan password.');
        }

        // Email disimpan terenkripsi; akun dicari lewat hash-nya.
        $user = User::findByEmail($email);

        if ($user) {
            if ($user->isSuperAdmin()) {
                Auth::logout();

                return redirect()->route('admin.login')
                    ->with('error', 'Akun Admin Web hanya bisa masuk lewat halaman login admin.');
            }

            if ($user->status === User::STATUS_SUSPENDED) {
                return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan.');
            }

            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $user->avatar ?: $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } else {
            $user = $this->createGoogleUser($googleUser, $email, $role);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        if ($user->hasBakulAccess() && ! $user->isMitra() && ! $user->isSuperAdmin()) {
            session()->forget('active_role');

            return redirect()->route('role.choose');
        }

        session()->put('active_role', $user->role);

        $profiles = app(ProfileService::class);

        if (! $profiles->isComplete($user)) {
            app(NotificationService::class)->profileIncomplete($user);

            return redirect()->to($profiles->completionUrl($user))
                ->with('warning', 'Akun Google kamu berhasil dibuat. Lengkapi profil dulu supaya bisa bertransaksi.');
        }

        return redirect()->intended(user_role_dashboard());
    }

    private function createGoogleUser($googleUser, string $email, string $role): User
    {
        return DB::transaction(function () use ($googleUser, $email, $role): User {
            $name = $googleUser->getName() ?: $email;

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(32),
                'role' => $role,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]);

            if ($role === User::ROLE_MITRA) {
                $user->umkmProfile()->create([
                    'business_name' => $name,
                    'city' => 'Kabupaten Brebes',
                    'province' => 'Jawa Tengah',
                    'status' => 'pending',
                ]);
            }

            if ($role === User::ROLE_BAKUL) {
                $base = Str::slug($name) ?: 'bakul';
                $slug = $base;
                $i = 2;

                while (BakulProfile::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }

                $user->bakulProfile()->create([
                    'store_name' => $name,
                    'slug' => $slug,
                    'city' => 'Kabupaten Brebes',
                    'province' => 'Jawa Tengah',
                    'status' => 'pending',
                ]);
            }

            return $user;
        });
    }

    /**
     * Redirect URI OAuth harus sama persis dengan origin yang sedang dibuka di browser,
     * karena cookie session (tempat `state` disimpan) menempel per-host + per-skema.
     * Contoh kasus gagal: halaman dibuka di https://zyura01store.web.id tetapi
     * GOOGLE_REDIRECT_URI menunjuk nilai lain (tanpa skema / path berbeda) → Google
     * menolak dengan redirect_uri_mismatch, atau callback kembali ke host lain sehingga
     * InvalidStateException.
     *
     * Karena itu URI dibangun dari request yang masuk: 127.0.0.1:8001, localhost:8001,
     * dan domain tunnel Cloudflare semuanya memakai origin-nya masing-masing. Skema https
     * terdeteksi benar lewat trustProxies('*') di bootstrap/app.php (X-Forwarded-Proto).
     * Nilai GOOGLE_REDIRECT_URI hanya dipakai sebagai cadangan bila host tidak terbaca.
     *
     * Daftarkan semua origin yang dipakai di Google Cloud Console → Credentials →
     * Authorized redirect URIs:
     *   http://127.0.0.1:8001/auth/google/callback
     *   http://localhost:8001/auth/google/callback
     *   https://zyura01store.web.id/auth/google/callback
     */
    private function dynamicRedirectUrl(): string
    {
        $configured = (string) config('services.google.redirect');
        $request = request();

        $host = $request->getHost();

        if (blank($host)) {
            return $configured;
        }

        return $request->getSchemeAndHttpHost().'/auth/google/callback';
    }
}
