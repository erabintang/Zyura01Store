<?php

namespace App\Services;

use App\Mail\ZyuraMail;
use App\Models\EmailLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\PaymentConfirmation;
use App\Models\RestockPayment;
use App\Models\RestockRequest;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Semua notifikasi in-app + email terpusat di sini.
 * Dipanggil oleh service order/pembayaran/kemitraan/setoran.
 */
class NotificationService
{
    public function __construct(private readonly SettingService $settings) {}

    // ----------------------------------------------------------------
    // Dasar
    // ----------------------------------------------------------------

    public function notify(User $user, string $type, string $title, string $body, array $data = [], ?string $link = null): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
            // Path relatif: tautan tetap benar di alamat lokal maupun domain publik.
            'link'    => relative_url($link),
        ]);
    }

    /**
     * Kirim email branded + catat ke email_logs (audit).
     */
    public function email(
        User $user,
        string $type,
        string $subject,
        string $heading,
        array $lines = [],
        array $rows = [],
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $attachments = []
    ): void {
        try {
            // Tautan email selalu mengarah ke alamat publik.
            $actionUrl = public_email_url($actionUrl);

            $mail = new ZyuraMail(
                subjectLine: $subject,
                heading: $heading,
                lines: $lines,
                rows: $rows,
                actionUrl: $actionUrl,
                actionLabel: $actionLabel,
                files: $attachments,
                preheader: $lines[0] ?? $subject,
            );

            if ($user->email_opt_out ?? false) {
                return;
            }

            config('zyura.mail_queue')
                ? Mail::to($user->email)->queue($mail)
                : Mail::to($user->email)->send($mail);

            EmailLog::create([
                'user_id'  => $user->id,
                'to_email' => mask_email($user->email),
                'subject'  => $subject,
                'type'     => $type,
                'data'     => ['rows' => $rows],
                'status'   => 'sent',
            ]);
        } catch (\Throwable $e) {
            Log::warning("Email [{$type}] gagal ke " . mask_email($user->email) . ": {$e->getMessage()}");

            try {
                EmailLog::create([
                    'user_id'  => $user->id,
                    'to_email' => mask_email($user->email),
                    'subject'  => $subject,
                    'type'     => $type,
                    'data'     => ['error' => $e->getMessage()],
                    'status'   => 'failed',
                ]);
            } catch (\Throwable) {
                // abaikan kegagalan logging
            }
        }
    }

    /**
     * @return array<int, User>
     */
    private function admins(): array
    {
        return User::where('role', User::ROLE_SUPER_ADMIN)->get()->all();
    }

    private function orderRows(Order $order): array
    {
        return [
            ['label' => 'No. Pesanan', 'value' => $order->order_number],
            ['label' => 'Status',      'value' => $order->statusLabel()],
            ['label' => 'Total',       'value' => rupiah($order->total)],
            ['label' => 'Toko Bakul',  'value' => $order->bakulUser?->bakulProfile?->store_name ?? $order->bakulUser?->name ?? '-'],
            ['label' => 'Mitra UMKM',  'value' => $order->umkmProfile?->business_name ?? '-'],
        ];
    }

    // ----------------------------------------------------------------
    // Pesanan
    // ----------------------------------------------------------------

    public function orderPlaced(Order $order): void
    {
        $buyer = $order->buyer;
        $order->loadMissing(['items', 'bakulUser.bakulProfile', 'umkmProfile', 'payment']);

        $this->notify(
            $buyer,
            'order_status',
            'Pesanan Berhasil Dibuat',
            "Pesanan #{$order->order_number} menunggu pembayaran " . rupiah($order->total) . '.',
            ['order_id' => $order->id],
            route('payment.thank-you', $order->order_number)
        );

        $this->email(
            $buyer,
            'order_placed',
            "Pesanan #{$order->order_number} menunggu pembayaran",
            'Pesanan kamu berhasil dibuat 🎉',
            [
                "Terima kasih sudah berbelanja di toko {$order->bakulUser?->bakulProfile?->store_name}.",
                'Selesaikan pembayaran lalu kirim bukti transfer agar pesanan segera diproses.',
            ],
            $this->orderRows($order),
            route('payment.thank-you', $order->order_number),
            'Konfirmasi Pembayaran'
        );

        if ($order->bakulUser) {
            $this->notify(
                $order->bakulUser,
                'order_status',
                'Pesanan Baru Masuk',
                "Pesanan #{$order->order_number} senilai " . rupiah($order->total) . ' menunggu pembayaran pembeli.',
                ['order_id' => $order->id],
                route('bakul.orders.show', $order->order_number)
            );

            $this->email(
                $order->bakulUser,
                'order_new_bakul',
                "Pesanan baru #{$order->order_number}",
                'Ada pesanan baru di toko kamu',
                ['Pembeli: ' . ($buyer->name ?? '-') . '. Pantau status pembayaran di panel Bakul.'],
                $this->orderRows($order),
                route('bakul.orders.show', $order->order_number),
                'Buka Pesanan'
            );
        }

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'order_status',
                'Pesanan Baru',
                "Pesanan #{$order->order_number} dibuat oleh {$buyer->name}.",
                ['order_id' => $order->id],
                route('admin.orders.show', $order->order_number)
            );
        }
    }

    public function orderStatusChanged(Order $order, string $oldStatus): void
    {
        $buyer = $order->buyer;
        $label = $order->statusLabel();

        $this->notify(
            $buyer,
            'order_status',
            "Status Pesanan: {$label}",
            "Pesanan #{$order->order_number} kini berstatus {$label}.",
            ['order_id' => $order->id, 'status' => $order->status],
            route('buyer.orders.show', $order->order_number)
        );

        $rows = $this->orderRows($order);
        if ($order->tracking_number) {
            $rows[] = ['label' => 'Nomor Resi', 'value' => $order->tracking_number];
        }
        if ($order->courier) {
            $rows[] = ['label' => 'Kurir', 'value' => trim($order->courier . ' ' . $order->courier_service)];
        }

        $headline = match ($order->status) {
            Order::WAITING_CONFIRMATION => 'Bukti pembayaran kamu sudah kami terima',
            Order::PROCESSING => 'Pesanan kamu sedang disiapkan',
            Order::SHIPPED    => 'Paket kamu sedang dalam perjalanan 🚚',
            Order::COMPLETED  => 'Pesanan selesai, terima kasih!',
            Order::CANCELLED  => 'Pesanan dibatalkan',
            default           => 'Update pesanan ' . $order->order_number,
        };

        $lines = ["Status terbaru: {$label}."];
        if ($order->status === Order::SHIPPED && $order->tracking_number) {
            $lines[] = "Nomor resi: {$order->tracking_number}. Kamu bisa melacak paket di situs kurir.";
        }
        if ($order->status === Order::COMPLETED) {
            $lines[] = 'Bantu UMKM tumbuh dengan memberi ulasan produk yang kamu beli.';
        }

        $this->email(
            $buyer,
            'order_status_' . $order->status,
            "Update pesanan #{$order->order_number}: {$label}",
            $headline,
            $lines,
            $rows,
            route('buyer.orders.show', $order->order_number),
            'Lihat Pesanan'
        );
    }

    // ----------------------------------------------------------------
    // Konfirmasi pembayaran
    // ----------------------------------------------------------------

    public function paymentSubmitted(PaymentConfirmation $conf): void
    {
        $order = $conf->order;
        $bakul = $order->bakulUser;
        $buyer = $order->buyer;

        $rows = [
            ['label' => 'No. Pesanan', 'value' => $order->order_number],
            ['label' => 'Metode',      'value' => $conf->methodLabel()],
            ['label' => 'Tujuan Bayar', 'value' => trim(($conf->payment_destination ?? '-') . ' ' . ($conf->account_number ?? $conf->va_number ?? ''))],
            ['label' => 'Nominal',     'value' => rupiah($conf->amount)],
            ['label' => 'Pengirim',    'value' => $conf->sender_name ?: '-'],
        ];

        if ($bakul) {
            $this->notify(
                $bakul,
                'payment',
                'Bukti Pembayaran Baru',
                "Pembeli mengirim bukti bayar pesanan #{$order->order_number}. Verifikasi dengan satu klik.",
                ['order_id' => $order->id, 'confirmation_id' => $conf->id],
                route('bakul.payments.index')
            );

            $this->email(
                $bakul,
                'payment_submitted_bakul',
                "Bukti pembayaran #{$order->order_number}",
                'Pembeli sudah mengirim bukti transfer',
                ['Verifikasi sekarang agar pesanan otomatis berubah ke status Diproses.'],
                $rows,
                route('bakul.payments.index'),
                'Verifikasi Pembayaran'
            );
        }

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'payment',
                'Submission Pembayaran Baru',
                "{$buyer->name} mengirim bukti bayar #{$order->order_number} via {$conf->methodLabel()}.",
                ['order_id' => $order->id, 'confirmation_id' => $conf->id],
                route('admin.payments.index')
            );

            $this->email(
                $admin,
                'payment_submitted_admin',
                "Submission baru #{$order->order_number}",
                'Ada konfirmasi pembayaran baru',
                ['Buka dashboard submission untuk memverifikasi.'],
                $rows,
                route('admin.payments.index'),
                'Buka Dashboard Submission'
            );
        }

        $this->email(
            $buyer,
            'payment_submitted_buyer',
            "Konfirmasi pembayaran #{$order->order_number} diterima",
            'Bukti pembayaran kamu sudah masuk ✅',
            ['Kami akan memverifikasi pembayaranmu. Status akan diperbarui dan dikabari lewat email.'],
            $rows,
            route('buyer.orders.show', $order->order_number),
            'Cek Status Pesanan'
        );
    }

    public function paymentVerified(PaymentConfirmation $conf): void
    {
        $order = $conf->order->fresh();
        $buyer = $order->buyer;

        $this->notify(
            $buyer,
            'payment',
            'Pembayaran Terverifikasi',
            "Pembayaran pesanan #{$order->order_number} terverifikasi. Pesanan sedang diproses.",
            ['order_id' => $order->id],
            route('buyer.orders.show', $order->order_number)
        );

        $this->email(
            $buyer,
            'payment_verified',
            "Pembayaran #{$order->order_number} terverifikasi",
            'Pembayaranmu sudah kami verifikasi 🎉',
            ['Pesanan sekarang diproses oleh toko. Kami kabari lagi saat paket dikirim.'],
            $this->orderRows($order),
            route('buyer.orders.show', $order->order_number),
            'Lihat Pesanan'
        );

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'payment',
                'Pembayaran Diverifikasi',
                "Konfirmasi #{$order->order_number} diverifikasi dan pesanan diproses.",
                ['order_id' => $order->id],
                route('admin.payments.index')
            );
        }
    }

    public function paymentRejected(PaymentConfirmation $conf, string $reason): void
    {
        $order  = $conf->order;
        $buyer  = $order->buyer;
        $reason = $reason !== '' ? $reason : 'Bukti pembayaran tidak sesuai.';

        $this->notify(
            $buyer,
            'payment',
            'Konfirmasi Pembayaran Ditolak',
            "Bukti pembayaran #{$order->order_number} ditolak. Alasan: {$reason}",
            ['order_id' => $order->id],
            route('payment.thank-you', $order->order_number)
        );

        $this->email(
            $buyer,
            'payment_rejected',
            "Bukti pembayaran #{$order->order_number} perlu diperbaiki",
            'Bukti pembayaran belum bisa kami terima',
            [$reason, 'Silakan kirim ulang bukti transfer yang benar melalui halaman konfirmasi.'],
            $this->orderRows($order),
            route('payment.thank-you', $order->order_number),
            'Kirim Ulang Bukti'
        );
    }

    // ----------------------------------------------------------------
    // Kemitraan
    // ----------------------------------------------------------------

    public function partnershipRequested(Partnership $p): void
    {
        $mitra = $p->umkmProfile->user;
        $bakul = $p->bakulUser;

        $this->notify($mitra, 'partnership', 'Permohonan Kemitraan Baru', "{$bakul->name} mengajukan kemitraan.", ['partnership_id' => $p->id], route('mitra.partnerships.show', $p->id));

        $this->email(
            $mitra,
            'partnership_requested',
            'Permohonan kemitraan baru',
            'Ada pemohon kemitraan baru',
            ["{$bakul->name} ({$bakul->roleLabel()}) mengajukan kerja sama dengan {$p->umkmProfile->business_name}."],
            [
                ['label' => 'Pemohon', 'value' => $bakul->name],
                ['label' => 'Peran saat ini', 'value' => $bakul->roleLabel()],
                ['label' => 'Toko', 'value' => $bakul->bakulProfile?->store_name ?? '-'],
            ],
            route('mitra.partnerships.show', $p->id),
            'Tinjau Permohonan'
        );
    }

    public function partnershipApproved(Partnership $p): void
    {
        $bakul = $p->bakulUser;

        $this->notify($bakul, 'partnership', 'Kemitraan Disetujui Mitra', 'Setujui perjanjian untuk mengaktifkan kemitraan.', ['partnership_id' => $p->id], route('bakul.partnerships.agreement', $p->id));

        $this->email(
            $bakul,
            'partnership_approved',
            'Kemitraan disetujui — tanda tangani perjanjian',
            'Mitra menyetujui permohonanmu',
            ['Baca perjanjian lalu setujui agar status kemitraan menjadi AKTIF dan etalase bisa dibuka.'],
            [['label' => 'Mitra', 'value' => $p->umkmProfile->business_name]],
            route('bakul.partnerships.agreement', $p->id),
            'Baca Perjanjian'
        );
    }

    public function partnershipRejected(Partnership $p, string $reason): void
    {
        $this->notify($p->bakulUser, 'partnership', 'Permohonan Kemitraan Ditolak', $reason, ['partnership_id' => $p->id]);

        $this->email(
            $p->bakulUser,
            'partnership_rejected',
            'Permohonan kemitraan belum disetujui',
            'Permohonan kemitraan ditolak',
            [$reason, 'Kamu masih bisa mengajukan kemitraan ke Mitra UMKM lain.'],
            [['label' => 'Mitra', 'value' => $p->umkmProfile->business_name]],
            route('bakul.partnerships.index'),
            'Cari Mitra Lain'
        );
    }

    public function partnershipActivated(Partnership $p): void
    {
        $mitra = $p->umkmProfile->user;
        $bakul = $p->bakulUser;
        $store = $bakul->bakulProfile?->store_name ?? $bakul->name;

        foreach ([$mitra, $bakul] as $user) {
            $this->notify($user, 'partnership', 'Kemitraan Aktif', "Kemitraan {$p->umkmProfile->business_name} × {$store} kini AKTIF.", ['partnership_id' => $p->id]);
        }

        $this->email($mitra, 'partnership_active_mitra', 'Kemitraan aktif', 'Kemitraan baru sudah aktif', ["{$store} sekarang bisa menjual produkmu."], [
            ['label' => 'Mitra', 'value' => $p->umkmProfile->business_name],
            ['label' => 'Bakul', 'value' => $store],
        ], route('mitra.partnerships.show', $p->id), 'Lihat Kemitraan');

        $this->email($bakul, 'partnership_active_bakul', 'Kemitraan aktif', 'Etalase kamu siap dibuka 🎉', ['Pilih opsi harga dari Mitra lalu aktifkan produk di etalase.'], [
            ['label' => 'Mitra', 'value' => $p->umkmProfile->business_name],
        ], route('bakul.etalase.index'), 'Buka Etalase');
    }

    // ----------------------------------------------------------------
    // Setoran
    // ----------------------------------------------------------------

    public function settlementCreated(Settlement $s): void
    {
        $bakul = $s->bakulUser;

        $this->notify($bakul, 'settlement', 'Tagihan Setoran Baru', "Setoran {$s->settlement_number} sebesar " . rupiah($s->amount_due) . ' jatuh tempo ' . tanggal_id($s->due_date) . '.', ['settlement_id' => $s->id], route('bakul.settlements.show', $s->id));

        $this->email(
            $bakul,
            'settlement_created',
            "Tagihan setoran {$s->settlement_number}",
            'Tagihan setoran baru',
            ['Setoran wajib diselesaikan sebelum mengambil stok berikutnya.'],
            [
                ['label' => 'Mitra', 'value' => $s->umkmProfile->business_name],
                ['label' => 'Jumlah', 'value' => rupiah($s->amount_due)],
                ['label' => 'Jatuh tempo', 'value' => tanggal_id($s->due_date)],
            ],
            route('bakul.settlements.show', $s->id),
            'Lihat Tagihan'
        );
    }

    public function settlementVerified(Settlement $s, float $amount): void
    {
        $mitra = $s->umkmProfile->user;

        $this->notify($s->bakulUser, 'settlement', 'Setoran Diverifikasi', 'Setoran ' . rupiah($amount) . ' telah diverifikasi Mitra.', ['settlement_id' => $s->id], route('bakul.settlements.show', $s->id));
        $this->notify($mitra, 'settlement', 'Setoran Diterima', $s->bakulUser->name . ' menyetor ' . rupiah($amount) . '.', ['settlement_id' => $s->id], route('mitra.settlements.show', $s->id));

        $this->email($s->bakulUser, 'settlement_verified', 'Setoran diverifikasi', 'Setoranmu sudah diverifikasi', ['Sisa tagihan: ' . rupiah($s->remainingBalance())], [
            ['label' => 'Nomor setoran', 'value' => $s->settlement_number],
            ['label' => 'Jumlah', 'value' => rupiah($amount)],
        ], route('bakul.settlements.show', $s->id), 'Lihat Setoran');
    }

    // ----------------------------------------------------------------
    // Restock (Bakul meminta stok ke Mitra)
    // ----------------------------------------------------------------

    public function restockRequested(RestockRequest $r): void
    {
        $r->loadMissing(['partnership.umkmProfile', 'partnership.bakulUser.bakulProfile', 'product']);

        $mitra = $r->partnership?->umkmProfile?->user;
        $bakul = $r->partnership?->bakulUser;
        $store = $bakul?->bakulProfile?->store_name ?? $bakul?->name ?? 'Bakul';

        if (! $mitra) {
            return;
        }

        $rows = [
            ['label' => 'Produk',       'value' => $r->product?->name ?? '-'],
            ['label' => 'Jumlah',       'value' => $r->quantity . ' pcs'],
            ['label' => 'Toko Bakul',   'value' => $store],
            ['label' => 'Nilai dasar',  'value' => rupiah($r->estimatedCost())],
        ];

        $this->notify(
            $mitra,
            'restock',
            'Permintaan Restock Baru',
            "{$store} meminta {$r->quantity} pcs {$r->product?->name}.",
            ['restock_id' => $r->id],
            route('mitra.restock.index')
        );

        $this->email(
            $mitra,
            'restock_requested',
            'Permintaan restock baru dari ' . $store,
            'Bakul meminta stok tambahan',
            ['Setujui permintaan agar stok langsung dikirim ke toko Bakul, atau tolak dengan alasan.'],
            $rows,
            route('mitra.restock.index'),
            'Tinjau Permintaan'
        );

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'restock',
                'Permintaan Restock',
                "{$store} meminta {$r->quantity} pcs {$r->product?->name} kepada {$r->partnership?->umkmProfile?->business_name}.",
                ['restock_id' => $r->id],
                route('admin.restock.index')
            );
        }
    }

    public function restockApproved(RestockRequest $r): void
    {
        $r->loadMissing(['partnership.umkmProfile', 'product', 'priceOption']);

        $bakul = $r->requester;

        if (! $bakul) {
            return;
        }

        $mitraName = $r->partnership?->umkmProfile?->business_name ?? 'Mitra';

        $this->notify(
            $bakul,
            'restock',
            'Stok Restock Dikirim',
            "{$mitraName} mengirim {$r->quantity} pcs {$r->product?->name} ke etalase kamu.",
            ['restock_id' => $r->id],
            route('bakul.restock.index')
        );

        $this->email(
            $bakul,
            'restock_approved',
            'Restock disetujui — stok sudah masuk',
            'Stok tambahan sudah dikirim Mitra',
            ['Barang sudah masuk ke stok toko kamu. Jual ke Pembeli, lalu setor harga dasar ke Mitra.'],
            [
                ['label' => 'Mitra',      'value' => $mitraName],
                ['label' => 'Produk',     'value' => $r->product?->name ?? '-'],
                ['label' => 'Jumlah',     'value' => $r->quantity . ' pcs'],
                ['label' => 'Harga jual', 'value' => rupiah($r->priceOption?->sell_price ?? 0)],
                ['label' => 'Nilai setor','value' => rupiah($r->estimatedCost())],
            ],
            route('bakul.etalase.index'),
            'Buka Etalase'
        );
    }

    public function restockRejected(RestockRequest $r): void
    {
        $bakul = $r->requester;

        if (! $bakul) {
            return;
        }

        $reason = $r->rejection_reason ?: 'Stok Mitra sedang tidak tersedia.';

        $this->notify(
            $bakul,
            'restock',
            'Permintaan Restock Ditolak',
            $reason,
            ['restock_id' => $r->id],
            route('bakul.restock.index')
        );

        $this->email(
            $bakul,
            'restock_rejected',
            'Permintaan restock belum disetujui',
            'Permintaan restock ditolak',
            [$reason, 'Kamu masih bisa meminta restock produk lain atau menghubungi Mitra.'],
            [['label' => 'Produk', 'value' => $r->product?->name ?? '-']],
            route('bakul.restock.index'),
            'Lihat Permintaan'
        );
    }

    // ----------------------------------------------------------------
    // Pembayaran Restock (Bakul → Mitra)
    // ----------------------------------------------------------------

    public function restockPaymentSubmitted(RestockPayment $payment): void
    {
        $payment->loadMissing(['restockRequest.partnership.umkmProfile', 'restockRequest.partnership.bakulUser.bakulProfile', 'restockRequest.product', 'payer']);

        $request = $payment->restockRequest;
        $mitra   = $request?->partnership?->umkmProfile?->user;
        $bakul   = $request?->partnership?->bakulUser;
        $store   = $bakul?->bakulProfile?->store_name ?? $bakul?->name ?? 'Bakul';

        $rows = [
            ['label' => 'Permintaan',  'value' => '#' . $request?->id],
            ['label' => 'Produk',      'value' => $request?->product?->name ?? '-'],
            ['label' => 'Jumlah',      'value' => ($request?->quantity ?? 0) . ' pcs'],
            ['label' => 'Nominal',     'value' => rupiah($payment->amount)],
            ['label' => 'Metode',      'value' => $payment->payment_method ?: '-'],
        ];

        if ($mitra) {
            $this->notify(
                $mitra,
                'restock',
                'Pembayaran Restock Masuk',
                "{$store} mengirim bukti bayar restock " . rupiah($payment->amount) . '. Verifikasi agar stok bisa dikirim.',
                ['restock_id' => $request?->id, 'payment_id' => $payment->id],
                route('mitra.restock.index')
            );

            $this->email(
                $mitra,
                'restock_payment_submitted',
                'Pembayaran restock dari ' . $store,
                'Bukti pembayaran restock perlu diverifikasi',
                ['Periksa bukti pembayaran. Stok baru dikirim ke Bakul setelah kamu memverifikasi.'],
                $rows,
                route('mitra.restock.index'),
                'Verifikasi Pembayaran'
            );
        }

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'restock',
                'Pembayaran Restock',
                "{$store} membayar restock " . rupiah($payment->amount) . ' kepada ' . ($request?->partnership?->umkmProfile?->business_name ?? 'Mitra') . '.',
                ['restock_id' => $request?->id],
                route('admin.restock.index')
            );
        }
    }

    public function restockPaymentVerified(RestockPayment $payment): void
    {
        $payment->loadMissing(['restockRequest.partnership.umkmProfile', 'restockRequest.product', 'restockRequest.priceOption']);

        $request = $payment->restockRequest;
        $bakul   = $request?->requester;
        $mitraName = $request?->partnership?->umkmProfile?->business_name ?? 'Mitra';

        if ($bakul) {
            $this->notify(
                $bakul,
                'restock',
                'Pembayaran Restock Terverifikasi',
                "{$mitraName} memverifikasi pembayaran. " . ($request?->quantity ?? 0) . ' pcs ' . ($request?->product?->name ?? 'produk') . ' sudah masuk etalase.',
                ['restock_id' => $request?->id],
                route('bakul.etalase.index')
            );

            $this->email(
                $bakul,
                'restock_payment_verified',
                'Pembayaran restock terverifikasi — stok dikirim',
                'Stok sudah masuk etalase kamu',
                ['Pembayaran restock diterima Mitra. Barang sekarang bisa dijual ke Pembeli.'],
                [
                    ['label' => 'Mitra',   'value' => $mitraName],
                    ['label' => 'Produk',  'value' => $request?->product?->name ?? '-'],
                    ['label' => 'Jumlah',  'value' => ($request?->quantity ?? 0) . ' pcs'],
                    ['label' => 'Nominal', 'value' => rupiah($payment->amount)],
                ],
                route('bakul.etalase.index'),
                'Buka Etalase'
            );
        }

        foreach ($this->admins() as $admin) {
            $this->notify(
                $admin,
                'restock',
                'Restock Terverifikasi',
                "Pembayaran restock #{$request?->id} terverifikasi; stok dikirim ke Bakul.",
                ['restock_id' => $request?->id],
                route('admin.restock.index')
            );
        }
    }

    public function restockPaymentRejected(RestockPayment $payment): void
    {
        $payment->loadMissing(['restockRequest.product']);
        $bakul = $payment->restockRequest?->requester;

        if (! $bakul) {
            return;
        }

        $reason = $payment->rejection_reason ?: 'Bukti pembayaran tidak sesuai.';

        $this->notify(
            $bakul,
            'restock',
            'Pembayaran Restock Ditolak',
            $reason,
            ['restock_id' => $payment->restock_request_id],
            route('bakul.restock.index')
        );

        $this->email(
            $bakul,
            'restock_payment_rejected',
            'Pembayaran restock perlu diperbaiki',
            'Bukti pembayaran restock ditolak',
            [$reason, 'Silakan unggah ulang bukti pembayaran yang benar.'],
            [['label' => 'Produk', 'value' => $payment->restockRequest?->product?->name ?? '-']],
            route('bakul.restock.index'),
            'Kirim Ulang Bukti'
        );
    }

    // ----------------------------------------------------------------
    // Akun
    // ----------------------------------------------------------------

    public function profileUpdated(User $user, array $changes = []): void
    {
        $this->notify($user, 'profile', 'Profil Diperbarui', 'Data profil akun kamu berhasil diubah.', [], route('buyer.profile.edit'));

        $this->email(
            $user,
            'profile_updated',
            'Profil akun diperbarui',
            'Data profil kamu berhasil diubah',
            ['Jika kamu tidak merasa melakukan perubahan ini, segera ubah password dan hubungi admin.'],
            collect($changes)->map(fn ($value, $label) => ['label' => ucfirst(str_replace('_', ' ', $label)), 'value' => (string) $value])->values()->all(),
            route('buyer.profile.edit'),
            'Buka Profil'
        );
    }

    public function passwordChanged(User $user): void
    {
        $this->notify($user, 'profile', 'Password Diubah', 'Password akun kamu baru saja diubah.', [], route('buyer.profile.edit'));

        $this->email(
            $user,
            'password_changed',
            'Password akun diubah',
            'Password berhasil diperbarui',
            ['Gunakan password baru untuk login berikutnya. Hubungi admin bila bukan kamu yang mengubahnya.'],
            [],
            route('buyer.profile.edit'),
            'Buka Profil'
        );
    }

    /**
     * Pengingat in-app agar pengguna melengkapi profil wajibnya.
     */
    public function profileIncomplete(User $user): void
    {
        $profiles = app(\App\Services\ProfileService::class);
        $missing  = $profiles->missing($user);

        if ($missing === []) {
            return;
        }

        // Cukup satu pengingat yang belum dibaca agar tidak spam.
        $alreadyReminded = $user->notifications()
            ->where('type', 'profile')
            ->where('title', 'Lengkapi Profil Kamu')
            ->where('is_read', false)
            ->exists();

        if ($alreadyReminded) {
            return;
        }

        $this->notify(
            $user,
            'profile',
            'Lengkapi Profil Kamu',
            'Data wajib yang belum diisi: ' . implode(', ', $missing) . '. Lengkapi agar bisa checkout, mengajukan kemitraan, dan berjualan.',
            ['missing' => $missing],
            $profiles->completionUrl($user)
        );
    }

    public function accountCreated(User $user): void
    {
        $this->email(
            $user,
            'account_created',
            'Selamat datang di ' . config('zyura.brand.name'),
            'Akun kamu berhasil dibuat 🎉',
            ['Lengkapi profil dan mulai jelajahi produk UMKM makanan Kabupaten Brebes.'],
            [['label' => 'Email', 'value' => $user->email], ['label' => 'Peran', 'value' => $user->roleLabel()]],
            $user->isMitra() ? route('mitra.dashboard') : ($user->isBakul() ? route('bakul.dashboard') : route('home')),
            'Mulai Sekarang'
        );
    }
}
