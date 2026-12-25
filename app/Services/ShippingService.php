<?php

namespace App\Services;

use App\Models\Address;
use Carbon\Carbon;

/**
 * Estimasi ongkos kirim tanpa gateway eksternal.
 *
 * Aturan yang dipakai:
 *  - Tarif dasar mengikuti kurir di config/zyura.php.
 *  - Pengali wilayah: kota sama 1x, provinsi sama 1,5x, luar provinsi 2x.
 *  - Sabtu & Minggu gratis ongkir.
 *
 * Estimasi ini deterministik dan dapat diaudit; bukan hasil manipulasi harga.
 */
class ShippingService
{
    public function isFreeDay(?Carbon $date = null): bool
    {
        $date ??= now();

        return $date->isSaturday() || $date->isSunday();
    }

    /**
     * @return array<string, array{label:string, etd:string, cost:int, free:bool}>
     */
    public function options(?Address $address, ?string $sellerCity = null, ?string $sellerProvince = null): array
    {
        $free = $this->isFreeDay();
        $multiplier = $this->multiplier($address, $sellerCity, $sellerProvince);

        return collect(config('zyura.couriers'))
            ->map(function (array $courier, string $key) use ($free, $multiplier): array {
                $cost = $free ? 0 : $this->roundUp((int) $courier['cost'] * $multiplier);

                return [
                    'label' => $courier['label'],
                    'etd'   => $courier['etd'],
                    'cost'  => $cost,
                    'free'  => $free,
                ];
            })
            ->all();
    }

    private function multiplier(?Address $address, ?string $sellerCity, ?string $sellerProvince): float
    {
        $buyerCity     = $this->normalize($address?->city);
        $buyerProvince = $this->normalize($address?->province);
        $sellerCity    = $this->normalize($sellerCity);
        $sellerProvince = $this->normalize($sellerProvince);

        if ($buyerCity !== '' && $buyerCity === $sellerCity) {
            return 1.0;
        }

        if ($buyerProvince !== '' && $buyerProvince === $sellerProvince) {
            return 1.5;
        }

        return 2.0;
    }

    private function normalize(?string $value): string
    {
        return strtolower(trim((string) $value));
    }

    private function roundUp(int $value): int
    {
        return (int) (ceil($value / 500) * 500);
    }
}
