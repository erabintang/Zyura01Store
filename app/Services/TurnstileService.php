<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    /**
     * Captcha hanya aktif bila site key & secret key Cloudflare sudah diisi.
     */
    public function enabled(): bool
    {
        return filled(config('smexpo.turnstile.site_key'))
            && filled(config('smexpo.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        return config('smexpo.turnstile.site_key');
    }

    /**
     * Verifikasi token Turnstile ke endpoint Cloudflare.
     * Saat captcha belum dikonfigurasi, permintaan dianggap lolos.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post(config('smexpo.turnstile.verify_url'), array_filter([
                    'secret' => config('smexpo.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            return $response->successful() && (bool) $response->json('success');
        } catch (\Throwable $e) {
            Log::warning('Turnstile verification failed: '.$e->getMessage());

            return false;
        }
    }
}
