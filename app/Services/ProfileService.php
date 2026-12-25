<?php

namespace App\Services;

use App\Models\User;

/**
 * Syarat profil wajib untuk setiap peran.
 *
 * Profil boleh dilengkapi bertahap, tetapi transaksi penting (checkout,
 * mengajukan kemitraan, menjual produk) hanya dibuka bila profil lengkap.
 */
class ProfileService
{
    /**
     * Daftar syarat profil: label, status, dan tautan pelengkapnya.
     *
     * @return array<int, array{label: string, done: bool, url: string}>
     */
    public function checklist(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [];
        }

        return match ($user->role) {
            User::ROLE_MITRA => $this->mitraChecklist($user),
            User::ROLE_BAKUL => $this->bakulChecklist($user),
            default          => $this->buyerChecklist($user),
        };
    }

    /**
     * Label syarat yang belum diisi.
     *
     * @return array<int, string>
     */
    public function missing(User $user): array
    {
        return collect($this->checklist($user))
            ->reject(fn (array $item): bool => $item['done'])
            ->pluck('label')
            ->all();
    }

    public function isComplete(User $user): bool
    {
        return $this->missing($user) === [];
    }

    public function percent(User $user): int
    {
        $items = $this->checklist($user);

        if ($items === []) {
            return 100;
        }

        $done = count(array_filter($items, fn (array $item): bool => $item['done']));

        return (int) round($done / count($items) * 100);
    }

    /**
     * Halaman yang paling tepat untuk melengkapi profil peran ini.
     */
    public function completionUrl(User $user): string
    {
        return match ($user->role) {
            User::ROLE_MITRA => route('mitra.shop.edit'),
            User::ROLE_BAKUL => route('bakul.shop.edit'),
            default          => $this->buyerCompletionUrl($user),
        };
    }

    /**
     * Pembeli yang hanya kurang alamat diarahkan langsung ke halaman Alamat.
     */
    private function buyerCompletionUrl(User $user): string
    {
        if ($this->missing($user) === ['Alamat pengiriman']) {
            return route('buyer.addresses.index');
        }

        return route('buyer.profile.edit');
    }

    /**
     * @return array<int, array{label: string, done: bool, url: string}>
     */
    private function buyerChecklist(User $user): array
    {
        $address = $user->primaryAddress();

        $addressComplete = $address
            && filled($address->recipient_name)
            && filled($address->phone)
            && filled($address->address)
            && filled($address->city)
            && filled($address->province)
            && filled($address->postal_code);

        return [
            $this->item('Nama lengkap', filled($user->name), route('buyer.profile.edit')),
            $this->item('Nomor WhatsApp', filled($user->phone), route('buyer.profile.edit')),
            $this->item('Alamat pengiriman', $addressComplete, route('buyer.addresses.index')),
        ];
    }

    /**
     * @return array<int, array{label: string, done: bool, url: string}>
     */
    private function mitraChecklist(User $user): array
    {
        $umkm = $user->umkmProfile;

        $alamatLengkap = $umkm
            && filled($umkm->address)
            && filled($umkm->city)
            && filled($umkm->province)
            && filled($umkm->postal_code);

        return [
            $this->item('Nama pemilik', filled($user->name), route('mitra.shop.edit')),
            $this->item('Nomor WhatsApp', filled($user->phone), route('mitra.shop.edit')),
            $this->item('Nama usaha', filled($umkm?->business_name), route('mitra.shop.edit')),
            $this->item('Alamat usaha lengkap', $alamatLengkap, route('mitra.shop.edit')),
            $this->item('Rekening bank', $user->bankAccounts()->exists(), route('mitra.shop.edit')),
        ];
    }

    /**
     * @return array<int, array{label: string, done: bool, url: string}>
     */
    private function bakulChecklist(User $user): array
    {
        $bakul = $user->bakulProfile;

        $alamatLengkap = $bakul
            && filled($bakul->address)
            && filled($bakul->city)
            && filled($bakul->province);

        return [
            $this->item('Nama pemilik', filled($user->name), route('bakul.shop.edit')),
            $this->item('Nomor WhatsApp', filled($user->phone), route('bakul.shop.edit')),
            $this->item('Nama toko', filled($bakul?->store_name), route('bakul.shop.edit')),
            $this->item('Alamat toko lengkap', $alamatLengkap, route('bakul.shop.edit')),
            $this->item('Rekening bank', $user->bankAccounts()->exists(), route('bakul.shop.edit')),
        ];
    }

    /**
     * @return array{label: string, done: bool, url: string}
     */
    private function item(string $label, bool $done, string $url): array
    {
        return ['label' => $label, 'done' => $done, 'url' => $url];
    }
}
