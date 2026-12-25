<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Akses pengaturan aplikasi (tabel settings) dengan fallback ke config.
 * Di-cache per request agar tidak query berulang di setiap view.
 */
class SettingService
{
    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $this->cache = [];

        try {
            if (Schema::hasTable('settings')) {
                foreach (Setting::query()->get() as $row) {
                    $this->cache[$row->key] = $row->typedValue();
                }
            }
        } catch (\Throwable) {
            // Database belum siap (mis. saat artisan migrate) → pakai default config.
        }

        return $this->cache;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value, string $type = 'string', string $group = 'umum'): void
    {
        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
                'type'  => $type,
                'group' => $group,
            ]
        );

        $this->cache = null;
    }

    public function forget(): void
    {
        $this->cache = null;
    }

    /** Definisi field form konfirmasi pembayaran (form builder). */
    public function paymentFormFields(): array
    {
        $fields = $this->get('payment_form_fields');

        return is_array($fields) && $fields !== []
            ? $fields
            : config('zyura.payment_form_fields', []);
    }

    public function qrisPayload(): ?string
    {
        $payload = trim((string) $this->get('qris_payload', ''));

        return $payload !== '' ? $payload : null;
    }

    public function ewalletNumber(): ?string
    {
        $number = trim((string) $this->get('ewallet_number', ''));

        return $number !== '' ? $number : null;
    }

    public function paymentInstructions(): string
    {
        return (string) $this->get(
            'payment_instructions',
            'Transfer sesuai nominal tepat sampai 3 angka terakhir agar verifikasi lebih cepat.'
        );
    }

    /** Rekening bank admin untuk fee layanan */
    public function adminBankAccount(): ?array
    {
        $data = $this->get('admin_bank_account');
        return is_array($data) ? $data : null;
    }

    /** QRIS admin untuk fee layanan */
    public function adminQrisImage(): ?string
    {
        return $this->get('admin_qris_image');
    }

    /** Set admin payment channels */
    public function setAdminBankAccount(string $bankName, string $accountNumber, string $accountHolder): void
    {
        $this->set('admin_bank_account', [
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_holder' => $accountHolder,
        ], 'json', 'pembayaran');
    }

    public function setAdminQrisImage(string $path): void
    {
        $this->set('admin_qris_image', $path, 'string', 'pembayaran');
    }
}
