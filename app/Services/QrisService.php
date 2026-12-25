<?php

namespace App\Services;

/**
 * QRIS dinamis sederhana (EMVCo Merchant Presented Mode).
 *
 * Merchant mengunggah payload QRIS statis sekali (string "000201..."),
 * lalu service ini menyisipkan nominal pesanan pada tag 54 dan menghitung
 * ulang CRC16 sehingga pembeli tidak perlu mengetik nominal.
 */
class QrisService
{
    public function __construct(private readonly SettingService $settings) {}

    public function merchantPayload(): ?string
    {
        return $this->settings->qrisPayload();
    }

    /**
     * Bangun payload QRIS dinamis dengan nominal tertentu.
     */
    public function withAmount(float $amount, ?string $payload = null): ?string
    {
        $payload ??= $this->merchantPayload();

        if (! $payload) {
            return null;
        }

        $tags = $this->parse($payload);

        if ($tags === null) {
            return null;
        }

        $tags['01'] = '12'; // 12 = dynamic QR (nominal tetap)
        $tags['54'] = rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
        unset($tags['63']);

        return $this->compose($tags);
    }

    public function isConfigured(): bool
    {
        return $this->merchantPayload() !== null;
    }

    /**
     * @return array<string, string>|null
     */
    public function parse(string $payload): ?array
    {
        $payload = preg_replace('/\s+/', '', $payload) ?? '';
        $length  = strlen($payload);
        $offset  = 0;
        $tags    = [];

        while ($offset + 4 <= $length) {
            $id  = substr($payload, $offset, 2);
            $len = substr($payload, $offset + 2, 2);

            if (! ctype_digit($len)) {
                return null;
            }

            $len    = (int) $len;
            $value  = substr($payload, $offset + 4, $len);
            $offset += 4 + $len;

            if (strlen($value) !== $len) {
                return null;
            }

            $tags[$id] = $value;
        }

        return $tags === [] ? null : $tags;
    }

    /**
     * @param  array<string, string>  $tags
     */
    public function compose(array $tags): string
    {
        uksort($tags, fn ($a, $b) => strcmp($a, $b));

        $body = '';
        foreach ($tags as $id => $value) {
            $body .= $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
        }

        return $body . '6304' . $this->crc16($body . '6304');
    }

    /**
     * CRC16-CCITT (FALSE) sesuai spesifikasi EMVCo.
     */
    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
