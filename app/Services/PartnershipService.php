<?php

namespace App\Services;

use App\Models\BakulProfile;
use App\Models\Partnership;
use App\Models\PartnershipAgreement;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PartnershipService
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    /**
     * Bakul mengajukan kemitraan ke Mitra tertentu.
     */
    public function apply(User $bakul, UmkmProfile $umkm, ?string $notes = null): Partnership
    {
        // Cek jika kemitraan sudah ada (apapun statusnya)
        $existing = Partnership::where('umkm_profile_id', $umkm->id)
            ->where('bakul_user_id', $bakul->id)
            ->whereNotIn('status', ['rejected', 'terminated'])
            ->first();

        if ($existing) {
            throw new \DomainException('Anda sudah memiliki kemitraan dengan Mitra ini.');
        }

        $partnership = DB::transaction(function () use ($bakul, $umkm, $notes): Partnership {
            $p = Partnership::create([
                'umkm_profile_id' => $umkm->id,
                'bakul_user_id'   => $bakul->id,
                'status'          => 'pending',
                'notes'           => $notes,
            ]);

            // Buat versi perjanjian awal
            $this->createDefaultAgreement($p, $umkm);

            return $p;
        });

        $this->notifications->partnershipRequested($partnership);

        return $partnership;
    }

    /**
     * Mitra menyetujui permohonan kemitraan.
     *
     * Bila pemohon masih berperan Pembeli, akunnya diubah menjadi Bakul Ingser
     * pada saat persetujuan ini (email dapat dikoreksi Mitra lebih dulu).
     */
    public function approve(Partnership $p, UmkmProfile $mitra, ?string $storeName = null, ?string $email = null): void
    {
        if ($p->umkmProfile->id !== $mitra->id) {
            throw new \DomainException('Anda tidak berhak menyetujui kemitraan ini.');
        }

        if (! $p->isPending()) {
            throw new \DomainException('Kemitraan tidak dalam status menunggu.');
        }

        DB::transaction(function () use ($p, $storeName, $email): void {
            $user = $p->bakulUser;

            if ($user && $user->isPembeli()) {
                if ($email && strcasecmp($email, $user->email) !== 0) {
                    $user->update(['email' => $email]);
                }

                $user->update([
                    'role'   => User::ROLE_BAKUL,
                    'status' => User::STATUS_ACTIVE,
                ]);

                if (! $user->bakulProfile) {
                    $name = $storeName ?: $user->name;

                    $user->bakulProfile()->create([
                        'store_name'  => $name,
                        'slug'        => $this->uniqueBakulSlug($name),
                        'phone'       => $user->phone,
                        'city'        => 'Kabupaten Brebes',
                        'province'    => 'Jawa Tengah',
                        'status'      => 'active',
                        'verified_at' => now(),
                    ]);
                }
            }

            $p->update([
                'status'            => 'approved',
                'mitra_approved_at' => now(),
            ]);
        });

        $this->notifications->partnershipApproved($p->fresh());
    }

    private function uniqueBakulSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'bakul';
        $base = $slug;
        $i = 2;

        while (BakulProfile::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /**
     * Bakul menyetujui perjanjian kemitraan → kemitraan menjadi AKTIF.
     */
    public function signAgreement(Partnership $p, User $bakul): void
    {
        if ($p->bakul_user_id !== $bakul->id) {
            throw new \DomainException('Anda tidak berhak menandatangani perjanjian ini.');
        }

        if (! $p->isApproved()) {
            throw new \DomainException('Kemitraan belum disetujui Mitra.');
        }

        DB::transaction(function () use ($p): void {
            $agreement = $p->currentAgreement;
            if ($agreement) {
                $agreement->update([
                    'bakul_signed'    => true,
                    'bakul_signed_at' => now(),
                ]);
            }

            $p->update([
                'status'            => 'active',
                'bakul_approved_at' => now(),
                'activated_at'      => now(),
            ]);

            // Update total_bakul di profil Mitra
            $p->umkmProfile->increment('total_bakul');
        });

        $this->notifications->partnershipActivated($p);
    }

    /**
     * Mitra mengeluarkan Bakul dari kemitraan.
     * Bila Bakul tidak punya kemitraan lain, akunnya kembali menjadi Pembeli.
     */
    public function terminate(Partnership $p, UmkmProfile $mitra, string $reason = ''): void
    {
        if ($p->umkm_profile_id !== $mitra->id) {
            throw new \DomainException('Anda tidak berhak mengeluarkan Bakul ini.');
        }

        if (in_array($p->status, ['rejected', 'terminated'], true)) {
            throw new \DomainException('Kemitraan ini sudah tidak aktif.');
        }

        $wasActive = $p->isActive();

        DB::transaction(function () use ($p, $reason, $wasActive): void {
            $p->update([
                'status'           => 'terminated',
                'terminated_at'    => now(),
                'rejection_reason' => $reason !== '' ? $reason : $p->rejection_reason,
            ]);

            $bakul = $p->bakulUser;

            if (! $bakul) {
                return;
            }

            $stillPartner = Partnership::where('bakul_user_id', $bakul->id)
                ->whereIn('status', ['pending', 'approved', 'active'])
                ->exists();

            if (! $stillPartner) {
                // Profil toko dinonaktifkan (kolom enum: pending/active/suspended).
                $bakul->bakulProfile?->update(['status' => 'suspended']);
                $bakul->update(['role' => User::ROLE_PEMBELI]);
            }

            if ($wasActive) {
                $p->umkmProfile->decrement('total_bakul');
            }
        });

        $p->refresh();
        $bakul = $p->bakulUser;

        if (! $bakul) {
            return;
        }

        $alasan = $reason !== '' ? $reason : 'Kemitraan diakhiri oleh Mitra.';

        $this->notifications->notify(
            $bakul,
            'partnership',
            'Kemitraan Diakhiri',
            "{$alasan} Akun kamu berjalan kembali sebagai Pembeli.",
            ['partnership_id' => $p->id],
            route('home')
        );

        $this->notifications->email(
            $bakul,
            'partnership_terminated',
            'Kemitraan diakhiri',
            'Kamu dikeluarkan dari kemitraan',
            [$alasan, 'Kamu tetap bisa berbelanja sebagai Pembeli di ZYURA01 Store.'],
            [['label' => 'Mitra', 'value' => $p->umkmProfile->business_name]],
            route('home'),
            'Kembali ke Beranda'
        );
    }

    /**
     * Mitra menolak permohonan kemitraan.
     */
    public function reject(Partnership $p, UmkmProfile $mitra, string $reason = ''): void
    {
        if ($p->umkmProfile->id !== $mitra->id) {
            throw new \DomainException('Anda tidak berhak menolak kemitraan ini.');
        }

        $p->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Mitra membuat akun Bakul baru. Kemitraan disetujui Mitra, tetapi tetap
     * menunggu Bakul membaca & menandatangani perjanjian sebelum aktif.
     */
    public function inviteBakul(UmkmProfile $mitra, string $name, string $email, string $storeName): array
    {
        return DB::transaction(function () use ($mitra, $name, $email, $storeName): array {
            $password = \Illuminate\Support\Str::random(10);

            $user = User::create([
                'name'     => $name,
                'email'    => $email,
                // Password otomatis di-hash oleh cast `hashed` pada model User.
                'password' => $password,
                'role'     => User::ROLE_BAKUL,
                'status'   => 'active',
                'email_verified_at' => now(),
            ]);

            $user->bakulProfile()->create([
                'store_name' => $storeName,
                'slug'       => \Illuminate\Support\Str::slug($storeName) . '-' . \Illuminate\Support\Str::random(4),
                'status'     => 'active',
                'verified_at' => now(),
            ]);

            $p = Partnership::create([
                'umkm_profile_id'   => $mitra->id,
                'bakul_user_id'     => $user->id,
                'status'            => 'approved',
                'mitra_approved_at' => now(),
            ]);

            $this->createDefaultAgreement($p, $mitra);

            return ['user' => $user, 'password' => $password, 'partnership' => $p];
        });
    }

    private function createDefaultAgreement(Partnership $p, UmkmProfile $mitra): PartnershipAgreement
    {
        return PartnershipAgreement::create([
            'partnership_id' => $p->id,
            'version'        => 1,
            'is_current'     => true,
            'mitra_signed'   => true,
            'mitra_signed_at' => now(),
            'content'        => $this->defaultAgreementContent($mitra),
        ]);
    }

    private function defaultAgreementContent(UmkmProfile $mitra): string
    {
        return "
<h2>Perjanjian Kemitraan ZYURA01 Store</h2>
<p>Perjanjian ini dibuat antara <strong>{$mitra->business_name}</strong> (Mitra UMKM) dan Bakul Ingser yang bersangkutan.</p>

<h3>Ketentuan Umum</h3>
<ol>
    <li>Bakul Ingser berhak memasarkan produk Mitra sesuai opsi harga yang ditetapkan.</li>
    <li>Bakul tidak diperkenankan menjual di bawah harga minimum yang ditetapkan Mitra.</li>
    <li>Stok yang diterima harus dikelola dengan baik dan dilaporkan secara berkala.</li>
    <li>Setoran hasil penjualan wajib dilakukan sesuai jadwal yang disepakati.</li>
    <li>Kemitraan dapat diakhiri oleh salah satu pihak dengan pemberitahuan minimal 7 hari.</li>
</ol>

<h3>Hak dan Kewajiban Bakul Ingser</h3>
<ul>
    <li>Memasarkan produk dengan jujur dan bertanggung jawab.</li>
    <li>Menyetor hasil penjualan (harga dasar) kepada Mitra secara tepat waktu.</li>
    <li>Menjaga kualitas layanan kepada Pembeli.</li>
</ul>

<p><em>Dengan menandatangani perjanjian ini, kedua pihak menyetujui seluruh ketentuan di atas.</em></p>
        ";
    }
}
