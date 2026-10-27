<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->route('login')->with('error', 'Login dengan Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET terlebih dahulu.');
        }

        return Socialite::driver('google')
            ->redirectUrl($this->dynamicRedirectUrl())
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        // Google mengirim ?error=... ketika pengguna membatalkan atau konfigurasi OAuth
        // (redirect URI / consent screen) bermasalah. Tangani sebelum memanggil Socialite.
        $providerError = request()->query('error');

        if (! blank($providerError)) {
            $description = (string) request()->query('error_description', '');

            Log::warning('Google login ditolak provider.', [
                'error' => $providerError,
                'error_description' => $description,
                'query' => request()->query(),
            ]);

            $message = match ($providerError) {
                'access_denied' => 'Login dibatalkan. Anda menekan tombol batal atau akun Google tidak diizinkan.',
                'invalid_request', 'unauthorized_client' => 'Login Google belum dikonfigurasi dengan benar di server.',
                default => 'Gagal masuk dengan Google ('.$providerError.').',
            };

            return redirect()->route('login')->with('error', $message);
        }

        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl($this->dynamicRedirectUrl())
                ->user();
        } catch (\Throwable $e) {
            // Catat class, code, dan lokasi exception — pesan saja bisa kosong dan
            // membuat kegagalan OAuth mustahil didiagnosis dari log.
            Log::warning('Google login failed.', [
                'exception' => get_class($e),
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
                'file' => basename($e->getFile()).':'.$e->getLine(),
                'previous' => $e->getPrevious()
                    ? get_class($e->getPrevious()).' :: '.$e->getPrevious()->getMessage()
                    : null,
                'has_code' => (bool) request()->query('code'),
                'has_state_param' => (bool) request()->query('state'),
                // InvalidStateException hampir selalu berarti cookie session tidak
                // terbawa: redirect dibuka di host berbeda (localhost vs 127.0.0.1).
                'state_mismatch' => $e instanceof \Laravel\Socialite\Two\InvalidStateException,
                'session_has_state' => request()->session()->has('state'),
                'request_host' => request()->getHost(),
            ], ['exception' => $e]);

            $message = $e instanceof \Laravel\Socialite\Two\InvalidStateException
                ? 'Sesi login Google kedaluwarsa atau tidak cocok. Silakan coba lagi dari halaman login.'
                : 'Gagal masuk dengan Google. Silakan coba lagi.';

            return redirect()->route('login')->with('error', $message);
        }

        if (blank($googleUser->getEmail())) {
            Log::warning('Google login: akun Google tidak memberikan email.', [
                'google_id' => $googleUser->getId(),
            ]);

            return redirect()->route('login')->with('error', 'Akun Google Anda tidak membagikan alamat email. Gunakan email aktif lainnya.');
        }

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            if (! $user->google_id) {
                $user->forceFill(['google_id' => $googleUser->getId()])->save();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: 'Pengguna Google',
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => null,
                'role' => User::ROLE_CUSTOMER,
                'email_verified_at' => now(),
            ]);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->forceFill(['last_login_at' => now()])->save();

        Auth::login($user, true);
        request()->session()->regenerate();

        $target = route('account.dashboard');

        if ($user->isAdmin()) {
            $target = route('admin.dashboard');
        } elseif ($user->isSeller()) {
            $target = route('seller.dashboard');
        }

        return redirect()->intended($target)
            ->with('status', 'Berhasil masuk dengan Google. Selamat berbelanja!');
    }

    /**
     * Cookie session Laravel menempel per-host, sehingga state OAuth tidak cocok
     * bila halaman login dibuka di `localhost` sedangkan GOOGLE_REDIRECT_URI menunjuk
     * `127.0.0.1` (atau sebaliknya) — memicu InvalidStateException dengan pesan kosong.
     * Di lingkungan lokal, samakan redirect_uri dengan host browser agar callback
     * kembali ke origin yang sama dan cookie session terbawa. Produksi tetap konfigurasi.
     */
    private function dynamicRedirectUrl(): string
    {
        $configured = (string) config('services.google.redirect');
        $request = request();
        $host = $request->getHost();
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
        $isNgrokHost = preg_match('/(?:^|\.)ngrok(?:-free)?\.(?:app|dev|io)$/i', $host) === 1;

        if (! $isLocalHost && ! $isNgrokHost) {
            return $configured;
        }

        if (parse_url($configured, PHP_URL_HOST) === $host) {
            return $configured;
        }

        return $request->getScheme().'://'.$request->getHttpHost().'/auth/google/callback';
    }
}
