<?php

namespace Tests\Feature;

use App\Models\BakulProfile;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\PaymentConfirmation;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanelAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_semua_halaman_panel_merender(): void
    {
        $this->withoutExceptionHandling();

        $buyer = User::findByEmail('pembeli@zyura01.test');
        $mitra = User::findByEmail('mitra@zyura01.test');
        $bakul = User::findByEmail('bakul@zyura01.test');
        $admin = User::findByEmail('zyura01store@gmail.com');

        $order = Order::query()->first();
        $buyerOrder = Order::query()->where('user_id', $buyer->id)->first() ?? $order;
        $product = Product::query()->first();
        $partnership = Partnership::query()->first();
        $settlement = Settlement::query()->first();
        $confirmation = PaymentConfirmation::query()->first();
        $umkm = UmkmProfile::query()->first();
        $bakulProfile = BakulProfile::query()->first();
        $bakulReseller = \App\Models\ResellerProduct::query()
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $bakul->id)->where('status', 'active'))
            ->first();

        // Berkas bukti bayar untuk menguji route unduh berkas admin.
        Storage::disk('public')->put('bukti-uji/audit.jpg', 'uji');
        $confirmation?->forceFill(['proof_file' => 'bukti-uji/audit.jpg'])->save();

        $groups = [
            'pembeli' => [$buyer, [
                '/akun',
                '/akun/pesanan',
                $order ? '/akun/pesanan/'.$order->order_number : null,
                '/akun/alamat',
                '/akun/wishlist',
                '/akun/notifikasi',
                '/akun/profil',
                '/akun/notifikasi/jumlah',
                '/keranjang',
                '/checkout',
                '/menunggu-verifikasi',
                '/pilih-peran',
                '/pesanan/'.$buyerOrder->order_number.'/bayar',
                '/pesanan/'.$buyerOrder->order_number.'/status',
            ]],
            'mitra' => [$mitra, [
                '/mitra',
                '/mitra/produk',
                '/mitra/produk/baru',
                $product ? '/mitra/produk/'.$product->slug.'/edit' : null,
                '/mitra/kemitraan',
                $partnership ? '/mitra/kemitraan/'.$partnership->id : null,
                '/mitra/restock',
                '/mitra/retur',
                '/mitra/distribusi',
                '/mitra/distribusi/baru',
                $product ? '/mitra/distribusi/opsi-harga/'.$product->id : null,
                '/mitra/pesanan',
                $order ? '/mitra/pesanan/'.$order->order_number : null,
                '/mitra/setoran',
                $settlement ? '/mitra/setoran/'.$settlement->id : null,
                '/mitra/toko',
            ]],
            'bakul' => [$bakul, [
                '/bakul',
                '/bakul/etalase',
                $bakulReseller ? '/bakul/etalase/'.$bakulReseller->id.'/status-wa' : null,
                '/bakul/penjualan-luar',
                '/bakul/retur',
                '/bakul/restock',
                '/bakul/restock/baru',
                '/bakul/kemitraan',
                '/bakul/kemitraan/daftar',
                $partnership ? '/bakul/kemitraan/'.$partnership->id : null,
                $partnership ? '/bakul/kemitraan/'.$partnership->id.'/perjanjian' : null,
                '/bakul/pesanan',
                $order ? '/bakul/pesanan/'.$order->order_number : null,
                '/bakul/konfirmasi-bayar',
                '/bakul/setoran',
                $settlement ? '/bakul/setoran/'.$settlement->id : null,
                '/bakul/toko',
            ]],
            'admin' => [$admin, [
                '/admin',
                '/admin/pengguna',
                '/admin/pengguna/baru',
                '/admin/pengguna/'.$buyer->id.'/edit',
                '/admin/mitra',
                '/admin/bakul',
                '/admin/restock',
                '/admin/kategori',
                '/admin/wilayah',
                '/admin/produk',
                '/admin/pesanan',
                $order ? '/admin/pesanan/'.$order->order_number : null,
                '/admin/konfirmasi-bayar',
                '/admin/setoran',
                '/admin/biaya-layanan',
                '/admin/pengaturan',
                '/admin/basis-data',
                '/admin/basis-data/tabel/users',
                '/admin/konfirmasi-bayar/'.($confirmation->id ?? 1).'/berkas',
                '/admin/laporan',
                '/admin/laporan/ekspor?format=csv',
                '/admin/laporan/ekspor?format=pdf',
            ]],
            'publik' => [null, [
                '/umkm/'.$umkm->slug,
                '/toko/'.$bakulProfile->slug,
            ]],
        ];

        $problems = [];

        foreach ($groups as $role => [$user, $urls]) {
            foreach ($urls as $url) {
                if (! $url) {
                    continue;
                }

                try {
                    $request = $user ? $this->actingAs($user) : $this;
                    if ($role === 'bakul') {
                        $request = $this->actingAs($user)->withSession(['active_role' => 'bakul']);
                    }
                    $response = $request->get($url);
                    $status = $response->getStatusCode();

                    if ($status >= 500 || $status === 404) {
                        $problems[] = "{$role} {$url} => {$status}";
                    }
                } catch (\Throwable $e) {
                    $problems[] = "{$role} {$url} => ".get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine();
                }
            }
        }

        if ($problems !== []) {
            fwrite(STDERR, "\n=== MASALAH ===\n".implode("\n", $problems)."\n");
        }

        Storage::disk('public')->deleteDirectory('bukti-uji');

        $this->assertSame([], $problems);
    }
}
