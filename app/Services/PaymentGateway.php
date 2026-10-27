<?php

namespace App\Services;

/**
 * Memilih gateway pembayaran yang aktif berdasarkan config/payment.php.
 *
 * Urutan "auto": Midtrans (bila kunci ada) -> iPaymu (bila kunci ada) ->
 * virtual account simulasi bawaan aplikasi. Dengan begitu aplikasi tetap
 * berjalan sebelum kredensial diisi, dan otomatis beralih ke gateway
 * sungguhan begitu kunci dimasukkan ke .env.
 */
class PaymentGateway
{
    public const MIDTRANS = 'midtrans';

    public const IPAYMU = 'ipaymu';

    public const MANUAL = 'manual';

    public function __construct(
        private readonly MidtransService $midtrans,
        private readonly IpaymuService $ipaymu,
    ) {}

    public function active(): string
    {
        $driver = (string) config('payment.driver', 'auto');

        if ($driver === self::MIDTRANS) {
            return $this->midtrans->enabled() ? self::MIDTRANS : self::MANUAL;
        }

        if ($driver === self::IPAYMU) {
            return $this->ipaymu->enabled() ? self::IPAYMU : self::MANUAL;
        }

        if ($driver === self::MANUAL) {
            return self::MANUAL;
        }

        // auto
        if ($this->midtrans->enabled()) {
            return self::MIDTRANS;
        }

        if ($this->ipaymu->enabled()) {
            return self::IPAYMU;
        }

        return self::MANUAL;
    }

    /**
     * Tombol simulasi pembayaran hanya boleh muncul saat mode demo aktif.
     */
    public function demo(): bool
    {
        return (bool) config('payment.demo', false);
    }

    public function label(?string $gateway = null): string
    {
        return match ($gateway ?? $this->active()) {
            self::MIDTRANS => 'Midtrans',
            self::IPAYMU => 'iPaymu',
            default => 'Virtual Account (simulasi)',
        };
    }

    public function isSandbox(?string $gateway = null): bool
    {
        return match ($gateway ?? $this->active()) {
            self::MIDTRANS => ! $this->midtrans->isProduction(),
            self::IPAYMU => $this->ipaymu->isSandbox(),
            default => true,
        };
    }

    public function midtrans(): MidtransService
    {
        return $this->midtrans;
    }

    public function ipaymu(): IpaymuService
    {
        return $this->ipaymu;
    }
}
