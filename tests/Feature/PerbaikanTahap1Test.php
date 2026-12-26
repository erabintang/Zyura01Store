<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\ResellerProduct;
use App\Models\Settlement;
use App\Models\StockMovement;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentConfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji perbaikan Tahap 1 untuk temuan 2, 3, 4, 5, dan 7.
 *
 * Semua uji berjalan di SQLite :memory: (lihat phpunit.xml) dan tidak
 * menyentuh database MariaDB asli.
 */
class PerbaikanTahap1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ---------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------

    private function buyer(): User   { return User::findByEmail('pembeli@zyura01.test'); }
    private function mitra1(): User  { return User::findByEmail('mitra@zyura01.test'); }
    private function mitra2(): User  { return User::findByEmail('mitra2@zyura01.test'); }
    private function bakul(): User   { return User::findByEmail('bakul@zyura01.test'); }
    private function admin(): User   { return User::findByEmail('zyura01store@gmail.com'); }

    private function resellerProduct(string $slug): ResellerProduct
    {
        return ResellerProduct::query()
            ->whereHas('product', fn ($q) => $q->where('slug', $slug))
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->firstOrFail();
    }

    /** @param array<int, int> $items reseller_product_id => jumlah */
    private function placeOrder(User $buyer, array $items, array $extra = []): Order
    {
        foreach ($items as $rpId => $qty) {
            $this->actingAs($buyer)->post('/keranjang/'.$rpId, ['quantity' => $qty]);
        }

        $this->actingAs($buyer)->post('/checkout', array_merge([
            'address_id' => $buyer->primaryAddress()->id,
            'courier'    => 'jne',
            'setuju'     => 1,
        ], $extra));

        return Order::query()->latest('id')->firstOrFail();
    }

    // ---------------------------------------------------------------
    // Lingkungan uji
    // ---------------------------------------------------------------

    public function test_lingkungan_test_benar_benar_sqlite_memori(): void
    {
        $connection = DB::connection();

        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());
    }

    // ---------------------------------------------------------------
    // Temuan 2: satu pesanan hanya untuk satu Mitra UMKM
    // ---------------------------------------------------------------

    public function test_tambah_keranjang_menolak_produk_dari_mitra_berbeda(): void
    {
        $buyer = $this->buyer();
        $rpMitra1 = $this->resellerProduct('keripik-singkong'); // Dapur Bu Tini
        $rpMitra2 = $this->resellerProduct('sale-pisang');      // Snack Bumiayu

        $this->actingAs($buyer)->post('/keranjang/'.$rpMitra1->id, ['quantity' => 1]);

        $response = $this->actingAs($buyer)->post('/keranjang/'.$rpMitra2->id, ['quantity' => 1]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Mitra', (string) session('error'));

        $cart = Cart::where('user_id', $buyer->id)->firstOrFail();
        $this->assertSame(1, $cart->items()->count());
        $this->assertDatabaseMissing('cart_items', [
            'cart_id'             => $cart->id,
            'reseller_product_id' => $rpMitra2->id,
        ]);
    }

    public function test_checkout_menolak_keranjang_campuran_dua_mitra(): void
    {
        $buyer = $this->buyer();
        $rpMitra1 = $this->resellerProduct('keripik-singkong');
        $rpMitra2 = $this->resellerProduct('sale-pisang');

        $cart = Cart::firstOrCreate(['user_id' => $buyer->id]);

        foreach ([$rpMitra1, $rpMitra2] as $rp) {
            $cart->items()->create([
                'product_id'          => $rp->product_id,
                'reseller_product_id' => $rp->id,
                'price_option_id'     => $rp->price_option_id,
                'quantity'            => 1,
                'price_at_add'        => $rp->sellPrice(),
            ]);
        }

        $orderCount = Order::count();

        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $buyer->primaryAddress()->id,
            'courier'    => 'jne',
            'setuju'     => 1,
        ])->assertSessionHas('error');

        $this->assertStringContainsString('Mitra', (string) session('error'));
        $this->assertSame($orderCount, Order::count());

        // Service juga menolak bila dipanggil langsung.
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Mitra UMKM');

        app(OrderService::class)->createFromCart(
            $buyer,
            $cart,
            $buyer->primaryAddress(),
            ['courier' => 'JNE Reguler', 'shipping_cost' => 12000]
        );
    }

    // ---------------------------------------------------------------
    // Temuan 3: status pesanan
    // ---------------------------------------------------------------

    public function test_pesanan_belum_dibayar_tidak_bisa_diproses(): void
    {
        $order = Order::where('status', Order::PENDING_PAYMENT)->firstOrFail();

        $this->assertFalse($order->canTransitionTo(Order::PROCESSING));

        try {
            app(OrderService::class)->advance($order, Order::PROCESSING, 'paksa', $this->bakul());
            $this->fail('Pesanan belum dibayar tidak boleh diproses.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
        }

        // Rute Bakul menolak status processing.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/pesanan/'.$order->order_number.'/status', ['status' => 'processing'])
            ->assertSessionHasErrors('status');

        // Rute Mitra pemilik produk menolak status processing.
        $this->actingAs($this->mitra2())
            ->post('/mitra/pesanan/'.$order->order_number.'/status', ['status' => 'processing'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_pesanan_menunggu_konfirmasi_tidak_bisa_diproses_sebelum_diverifikasi(): void
    {
        $order = Order::where('status', Order::WAITING_CONFIRMATION)->firstOrFail();

        try {
            app(OrderService::class)->advance($order, Order::PROCESSING, 'paksa', $this->bakul());
            $this->fail('Pesanan belum terverifikasi tidak boleh diproses.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('belum dibayar', $e->getMessage());
        }

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->fresh()->status);

        // Setelah verifikasi, pesanan tetap bisa masuk processing.
        $confirmation = $order->paymentConfirmations()->where('status', 'pending')->firstOrFail();
        app(PaymentConfirmationService::class)->verify($confirmation, $this->bakul());

        $this->assertSame(Order::PROCESSING, $order->fresh()->status);
    }

    public function test_mitra_membatalkan_pesanan_mengembalikan_stok_sekali(): void
    {
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('keripik-singkong');
        $stokAwal = (int) $rp->stock_available;
        $terjualAwal = (int) $rp->stock_sold;

        $order = $this->placeOrder($buyer, [$rp->id => 2]);
        $this->assertSame($stokAwal - 2, (int) $rp->fresh()->stock_available);

        // Siapkan pesanan di status processing (sudah dibayar) lalu Mitra batalkan.
        $order->update(['status' => Order::PROCESSING]);

        $this->actingAs($this->mitra1())
            ->post('/mitra/pesanan/'.$order->order_number.'/status', ['status' => 'cancelled', 'note' => 'Stok habis'])
            ->assertRedirect();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame($terjualAwal, (int) $rp->fresh()->stock_sold);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());

        // Pembatalan kedua ditolak dan stok tidak kembali dua kali.
        try {
            app(OrderService::class)->advance($order->fresh(), Order::CANCELLED, 'lagi', $this->mitra1());
            $this->fail('Pembatalan kedua seharusnya ditolak.');
        } catch (\DomainException) {
            // diharapkan
        }

        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());
    }

    public function test_pembeli_membatalkan_pesanan_mengembalikan_stok_sekali(): void
    {
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('telur-asin');
        $stokAwal = (int) $rp->stock_available;

        $order = $this->placeOrder($buyer, [$rp->id => 1]);
        $this->assertSame($stokAwal - 1, (int) $rp->fresh()->stock_available);

        $this->actingAs($buyer)
            ->post('/akun/pesanan/'.$order->order_number.'/batal', ['reason' => 'Berubah pikiran'])
            ->assertRedirect();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());

        // Pembatalan ulang lewat rute ditolak dengan pesan, stok tetap.
        $this->actingAs($buyer)
            ->post('/akun/pesanan/'.$order->order_number.'/batal', ['reason' => 'lagi'])
            ->assertSessionHas('error');

        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());
    }

    // ---------------------------------------------------------------
    // Temuan 4: pesanan kedaluwarsa
    // ---------------------------------------------------------------

    public function test_perintah_kedaluwarsa_membatalkan_pending_payment_dan_mengembalikan_stok_sekali(): void
    {
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('telur-asin');
        $stokAwal = (int) $rp->stock_available;

        $order = $this->placeOrder($buyer, [$rp->id => 1]);
        $this->assertSame($stokAwal - 1, (int) $rp->fresh()->stock_available);

        $order->payment->update(['expires_at' => now()->subMinute()]);

        $this->artisan('zyura:expire-orders')->assertSuccessful();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame('expired', $order->payment->fresh()->status);
        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());

        // Dijalankan lagi: tidak ada stok atau mutasi ganda.
        $this->artisan('zyura:expire-orders')->assertSuccessful();

        $this->assertSame($stokAwal, (int) $rp->fresh()->stock_available);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('type', 'adjustment')->count());
    }

    public function test_perintah_kedaluwarsa_tidak_menyentuh_waiting_confirmation_dan_belum_lewat(): void
    {
        $menungguKonfirmasi = Order::where('status', Order::WAITING_CONFIRMATION)->firstOrFail();
        $menungguKonfirmasi->payment->update(['expires_at' => now()->subDay(), 'created_at' => now()->subDays(2)]);
        $menungguKonfirmasi->update(['created_at' => now()->subDays(2)]);

        $belumLelwat = Order::where('status', Order::PENDING_PAYMENT)->firstOrFail();
        $belumLelwat->payment->update(['expires_at' => null, 'created_at' => now()]);

        $this->artisan('zyura:expire-orders')->assertSuccessful();

        $this->assertSame(Order::WAITING_CONFIRMATION, $menungguKonfirmasi->fresh()->status);
        $this->assertNotSame('expired', $menungguKonfirmasi->payment->fresh()->status);

        $this->assertSame(Order::PENDING_PAYMENT, $belumLelwat->fresh()->status);
    }

    // ---------------------------------------------------------------
    // Temuan 5: total utang setoran = amount_due - amount_paid
    // ---------------------------------------------------------------

    public function test_total_utang_setoran_dikurangi_amount_paid(): void
    {
        $mitra2 = UmkmProfile::where('slug', 'snack-bumiayu')->firstOrFail();
        $bakul = $this->bakul();
        $partnership = Partnership::where('umkm_profile_id', $mitra2->id)
            ->where('bakul_user_id', $bakul->id)
            ->firstOrFail();

        Settlement::create([
            'partnership_id'     => $partnership->id,
            'bakul_user_id'      => $bakul->id,
            'umkm_profile_id'    => $mitra2->id,
            'settlement_number'  => 'STL-TEST-0001',
            'total_sales'        => 100000,
            'total_commission'   => 0,
            'amount_due'         => 100000,
            'amount_paid'        => 40000,
            'platform_fee_total' => 0,
            'status'             => 'partial',
            'due_date'           => now()->addDays(7),
        ]);

        // Sisa utang Mitra 2 hanya dari setoran baru: 100.000 - 40.000 = 60.000.
        $this->assertEquals(60000, Settlement::outstandingTotal(['umkm_profile_id' => $mitra2->id]));

        // Total keseluruhan: setoran seed (56.000) + setoran baru (60.000).
        $this->assertEquals(116000, Settlement::outstandingTotal());
        $this->assertEquals(116000, Settlement::outstandingTotal(['bakul_user_id' => $bakul->id]));

        $this->actingAs($this->mitra2())->get('/mitra/setoran')->assertOk()->assertSee(rupiah(60000));

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/setoran')
            ->assertOk()
            ->assertSee(rupiah(116000));

        $this->actingAs($this->admin())->get('/admin/setoran')->assertOk()->assertSee(rupiah(116000));
    }

    // ---------------------------------------------------------------
    // Temuan 7: harga berubah + snapshot harga dasar
    // ---------------------------------------------------------------

    public function test_harga_berubah_ditampilkan_dan_wajib_disetujui_saat_checkout(): void
    {
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('keripik-singkong');
        $hargaLama = (float) $rp->sellPrice();
        $hargaBaru = $hargaLama + 2000;

        $this->actingAs($buyer)->post('/keranjang/'.$rp->id, ['quantity' => 1]);

        // Harga opsi di etalase berubah setelah produk masuk keranjang.
        $rp->priceOption->update(['sell_price' => $hargaBaru]);

        $address = $buyer->primaryAddress();
        $orderCount = Order::count();

        $this->actingAs($buyer)->get('/checkout')
            ->assertOk()
            ->assertSee('Harga berubah sejak produk ditambahkan')
            ->assertSee(rupiah($hargaLama))
            ->assertSee(rupiah($hargaBaru))
            ->assertSee('setuju_harga_baru', false);

        // Tanpa persetujuan harga baru: pesanan tidak dibuat.
        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $address->id,
            'courier'    => 'jne',
            'setuju'     => 1,
        ])->assertSessionHas('error');

        $this->assertStringContainsString('Setujui harga baru', (string) session('error'));
        $this->assertSame($orderCount, Order::count());

        // Dengan persetujuan: pesanan memakai harga baru.
        $this->actingAs($buyer)->post('/checkout', [
            'address_id'        => $address->id,
            'courier'           => 'jne',
            'setuju'            => 1,
            'setuju_harga_baru' => 1,
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $item = $order->items()->firstOrFail();

        $this->assertEquals($hargaBaru, (float) $item->sell_price_snapshot);
        $this->assertEquals($hargaBaru, (float) $order->subtotal);
    }

    public function test_snapshot_harga_dasar_mengikuti_distribusi_bukan_harga_produk_saat_ini(): void
    {
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('keripik-singkong');
        $produk = $rp->product;

        // Harga dasar produk diubah setelah stok diserahkan ke Bakul.
        $produk->update(['base_price' => 99999]);

        $order = $this->placeOrder($buyer, [$rp->id => 1]);
        $item = $order->items()->firstOrFail();

        // Snapshot mengikuti distribusi (12.000), bukan harga produk terkini (99.999).
        $this->assertEquals(12000, (float) $item->base_price_snapshot);
        $this->assertNotEquals(99999, (float) $item->base_price_snapshot);
    }
}
