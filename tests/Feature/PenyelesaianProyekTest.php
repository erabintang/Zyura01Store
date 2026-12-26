<?php

namespace Tests\Feature;

use App\Mail\ZyuraMail;
use App\Models\OfflineSale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partnership;
use App\Models\PaymentConfirmation;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\RestockPayment;
use App\Models\RestockRequest;
use App\Models\Settlement;
use App\Models\StockMovement;
use App\Models\StockReturn;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\AiAssistantService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\RecommendationService;
use App\Services\RestockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Uji penyelesaian proyek: model titip jual, fitur Tahap 2, keamanan Tahap 3.
 * Semua uji berjalan di SQLite :memory: (lihat phpunit.xml).
 */
class PenyelesaianProyekTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function buyer(): User  { return User::findByEmail('pembeli@zyura01.test'); }
    private function mitra1(): User { return User::findByEmail('mitra@zyura01.test'); }
    private function mitra2(): User { return User::findByEmail('mitra2@zyura01.test'); }
    private function bakul(): User  { return User::findByEmail('bakul@zyura01.test'); }
    private function admin(): User  { return User::findByEmail('zyura01store@gmail.com'); }

    private function resellerProduct(string $slug): ResellerProduct
    {
        return ResellerProduct::query()
            ->whereHas('product', fn ($q) => $q->where('slug', $slug))
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->firstOrFail();
    }

    private function placeOrder(User $buyer, array $items): Order
    {
        foreach ($items as $rpId => $qty) {
            $this->actingAs($buyer)->post('/keranjang/'.$rpId, ['quantity' => $qty]);
        }

        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $buyer->primaryAddress()->id,
            'courier'    => 'jne',
            'setuju'     => 1,
        ]);

        return Order::query()->latest('id')->firstOrFail();
    }

    // ---------------------------------------------------------------
    // Temuan 1 & 6: model titip jual
    // ---------------------------------------------------------------

    public function test_restock_titip_jual_disetujui_langsung_mengirim_stok_tanpa_pembayaran(): void
    {
        $bakul = $this->bakul();
        $rp = $this->resellerProduct('keripik-singkong');
        $product = $rp->product;
        $partnership = $rp->partnership;

        $stokBakulAwal = (int) $rp->stock_available;
        $stokMitraAwal = (int) $product->stock_mitra;

        $service = app(RestockService::class);
        $request = $service->request($partnership, $product, $rp->priceOption, 3, 'Uji titip jual', $bakul);

        $service->approve($request, $this->mitra1());

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->notNullDistribution($request);
        $this->assertSame($stokBakulAwal + 3, (int) $rp->fresh()->stock_available);
        $this->assertSame($stokMitraAwal - 3, (int) $product->fresh()->stock_mitra);
        $this->assertSame(0, RestockPayment::count());

        // Pembayaran di muka ditolak pada model titip jual.
        try {
            $service->pay($request, $bakul, null, null, null);
            $this->fail('Restock titip jual tidak boleh meminta pembayaran di muka.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('titip jual', $e->getMessage());
        }
    }

    private function notNullDistribution(RestockRequest $request): void
    {
        $this->assertNotNull($request->distribution_id);
    }

    public function test_pesanan_selesai_membuat_setoran_dari_barang_laku_dan_kegagalan_membatalkan_transisi(): void
    {
        $mitra1 = $this->mitra1();

        // Bagian 1: pesanan SHIPPED yang sah diselesaikan -> rincian setoran lahir
        // (digabung ke setoran terbuka milik kemitraan bila sudah ada).
        $shipped = Order::where('status', Order::SHIPPED)->firstOrFail();
        $detail = $shipped->items()->first();
        $this->assertDatabaseMissing('settlement_details', ['order_id' => $shipped->id]);

        app(OrderService::class)->advance($shipped, Order::COMPLETED, 'Selesai uji', $mitra1);

        $this->assertSame(Order::COMPLETED, $shipped->fresh()->status);
        $this->assertDatabaseHas('settlement_details', [
            'order_id'      => $shipped->id,
            'order_item_id' => $detail->id,
        ]);
        $this->assertGreaterThan(0, Settlement::outstandingTotal(['umkm_profile_id' => $shipped->umkm_profile_id]));

        // Bagian 2: pesanan SHIPPED berisi produk Mitra lain -> setoran gagal,
        // status tidak boleh berubah menjadi completed (tidak ditelan).
        $buyer = $this->buyer();
        $rp = $this->resellerProduct('keripik-singkong');
        $order = $this->placeOrder($buyer, [$rp->id => 1]);

        // Produk dari Mitra lain disisipkan untuk memicu penolakan SettlementService.
        $lain = Product::where('slug', 'sale-pisang')->firstOrFail();
        OrderItem::create([
            'order_id'            => $order->id,
            'product_id'          => $lain->id,
            'reseller_product_id' => $this->resellerProduct('sale-pisang')->id,
            'product_name'        => $lain->name,
            'product_image'       => $lain->imageUrl(),
            'base_price_snapshot' => $lain->base_price,
            'sell_price_snapshot' => $lain->base_price,
            'quantity'            => 1,
            'subtotal'            => $lain->base_price,
        ]);

        $order->update(['status' => Order::SHIPPED]);
        PaymentConfirmation::create([
            'payment_id'     => $order->payment->id,
            'order_id'       => $order->id,
            'payment_method' => 'bank_transfer',
            'amount'         => $order->total,
            'status'         => 'verified',
            'submitted_at'   => now(),
        ]);

        $detailCountBefore = \App\Models\SettlementDetail::where('order_id', $order->id)->count();

        try {
            app(OrderService::class)->advance($order->fresh(), Order::COMPLETED, 'Paksa selesai', $mitra1);
            $this->fail('Setoran gagal seharusnya membatalkan transisi completed.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Mitra lain', $e->getMessage());
        }

        $this->assertSame(Order::SHIPPED, $order->fresh()->status);
        $this->assertSame($detailCountBefore, \App\Models\SettlementDetail::where('order_id', $order->id)->count());
    }

    // ---------------------------------------------------------------
    // Tahap 2: fitur pembeda
    // ---------------------------------------------------------------

    public function test_penjualan_luar_website_mengurangi_stok_dan_menambah_kewajiban_setoran(): void
    {
        $bakul = $this->bakul();
        $rp = $this->resellerProduct('keripik-singkong');
        $stokAwal = (int) $rp->stock_available;
        $terjualAwal = (int) $rp->stock_sold;
        $mitraId = $rp->partnership->umkm_profile_id;
        $dueAwal = Settlement::outstandingTotal(['umkm_profile_id' => $mitraId]);

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/penjualan-luar', [
                'reseller_product_id' => $rp->id,
                'quantity'            => 2,
                'sell_price'          => 15000,
                'channel'             => 'whatsapp',
                'buyer_name'          => 'Bu Sri',
                'sold_at'             => now()->format('Y-m-d'),
            ])
            ->assertRedirect(route('bakul.offline-sales.index'));

        $sale = OfflineSale::latest('id')->firstOrFail();
        $this->assertSame(2, $sale->quantity);
        $this->assertEquals(30000, (float) $sale->total_sale);
        $this->assertEquals(24000, (float) $sale->total_base); // 2 x 12.000 harga dasar distribusi

        $this->assertSame($stokAwal - 2, (int) $rp->fresh()->stock_available);
        $this->assertSame($terjualAwal + 2, (int) $rp->fresh()->stock_sold);

        $this->assertEquals($dueAwal + 24000, Settlement::outstandingTotal(['umkm_profile_id' => $mitraId]));
        $this->assertDatabaseHas('settlement_details', ['offline_sale_id' => $sale->id, 'order_id' => null]);

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/penjualan-luar')
            ->assertOk()
            ->assertSee('Penjualan WhatsApp / Tunai')
            ->assertSee('Keripik Singkong');

        // Harga di bawah harga dasar ditolak dan stok tetap.
        $stokSebelumTolak = (int) $rp->fresh()->stock_available;
        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/penjualan-luar', [
                'reseller_product_id' => $rp->id,
                'quantity'            => 1,
                'sell_price'          => 5000,
                'channel'             => 'tunai',
            ])
            ->assertSessionHas('error');

        $this->assertSame($stokSebelumTolak, (int) $rp->fresh()->stock_available);
    }

    public function test_retur_titip_jual_mengembalikan_stok_ke_mitra_setelah_disetujui(): void
    {
        $bakul = $this->bakul();
        $rp = $this->resellerProduct('keripik-singkong');
        $product = $rp->product;
        $stokBakulAwal = (int) $rp->stock_available;
        $stokTotalAwal = (int) $rp->stock_total;
        $stokMitraAwal = (int) $product->stock_mitra;

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/retur', [
                'reseller_product_id' => $rp->id,
                'quantity'            => 2,
                'reason'              => 'Tidak laku',
            ])
            ->assertRedirect(route('bakul.returns.index'));

        $return = StockReturn::latest('id')->firstOrFail();
        $this->assertSame('pending', $return->status);

        // Mitra lain tidak boleh menyetujui.
        $this->actingAs($this->mitra2())
            ->post('/mitra/retur/'.$return->id.'/setujui')
            ->assertSessionHas('error');
        $this->assertSame('pending', $return->fresh()->status);

        // Mitra pemilik menyetujui -> stok kembali satu kali.
        $this->actingAs($this->mitra1())
            ->post('/mitra/retur/'.$return->id.'/setujui')
            ->assertRedirect();

        $this->assertSame('approved', $return->fresh()->status);
        $this->assertSame($stokBakulAwal - 2, (int) $rp->fresh()->stock_available);
        $this->assertSame($stokTotalAwal - 2, (int) $rp->fresh()->stock_total);
        $this->assertSame($stokMitraAwal + 2, (int) $product->fresh()->stock_mitra);
        $this->assertSame(1, StockMovement::where('type', 'in_return')->where('product_id', $product->id)->where('quantity', 2)->count());

        // Persetujuan kedua ditolak, stok tidak berubah lagi.
        $this->actingAs($this->mitra1())
            ->post('/mitra/retur/'.$return->id.'/setujui')
            ->assertSessionHas('error');
        $this->assertSame($stokMitraAwal + 2, (int) $product->fresh()->stock_mitra);

        $this->actingAs($this->mitra1())->get('/mitra/retur')->assertOk()->assertSee('Retur Barang dari Bakul');
        $this->actingAs($bakul)->withSession(['active_role' => 'bakul'])->get('/bakul/retur')->assertOk();
    }

    public function test_dasbor_bakul_menampilkan_ringkasan_stok_laku_utang_dan_jatuh_tempo_per_mitra(): void
    {
        $response = $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul');

        $response->assertOk()
            ->assertSee('Ringkasan per Mitra')
            ->assertSee('Dapur Bu Tini')
            ->assertSee('Snack Bumiayu')
            ->assertSee('Jatuh tempo');
    }

    public function test_tombol_status_wa_menampilkan_foto_harga_dan_teks_siap_salin(): void
    {
        $bakul = $this->bakul();
        $rp = $this->resellerProduct('keripik-singkong');

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/etalase/'.$rp->id.'/status-wa')
            ->assertOk()
            ->assertSee('Buat Status WhatsApp')
            ->assertSee($rp->product->name)
            ->assertSee(rupiah($rp->sellPrice()))
            ->assertSee('Unduh foto produk')
            ->assertSee('Salin teks')
            ->assertSee('wa.me/?text=', false);

        // Bakul lain tidak boleh membuka etalase Bakul ini.
        $this->actingAs(User::findByEmail('bakul2@zyura01.test'))
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/etalase/'.$rp->id.'/status-wa')
            ->assertForbidden();
    }

    // ---------------------------------------------------------------
    // Tahap 3: keamanan & tampilan
    // ---------------------------------------------------------------

    public function test_bukti_bayar_hanya_bisa_dibuka_pihak_berhak(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $order = Order::where('status', Order::WAITING_CONFIRMATION)->firstOrFail();
        $confirmation = $order->paymentConfirmations()->firstOrFail();
        $path = 'bukti-bayar/'.$order->order_number.'/product/uji.jpg';
        $confirmation->update(['proof_file' => $path]);
        Storage::disk('local')->put($path, 'isi-bukti');

        $url = route('proof.show', ['path' => $path]);
        $this->assertStringContainsString('/bukti/', $url);

        // Tanpa login ditolak.
        $this->get($url)->assertForbidden();

        // Pembeli lain ditolak.
        $other = User::create([
            'name' => 'Pembeli Lain', 'email' => 'lain@zyura01.test', 'password' => 'password',
            'role' => User::ROLE_PEMBELI, 'status' => 'active', 'email_verified_at' => now(),
        ]);
        $this->actingAs($other)->get($url)->assertForbidden();

        // Mitra yang bukan pemilik produk pesanan ditolak.
        $this->actingAs($this->mitra1())->get($url)->assertForbidden();

        // Pemilik pesanan (pembeli), Bakul, Mitra produk, dan Admin boleh.
        $this->actingAs($order->buyer)->get($url)->assertOk();
        $this->actingAs($order->bakulUser)->withSession(['active_role' => 'bakul'])->get($url)->assertOk();
        $this->actingAs($order->umkmProfile->user)->get($url)->assertOk();
        $this->actingAs($this->admin())->get($url)->assertOk();

        // Jalur /storage langsung tidak boleh menyajikan bukti.
        $this->actingAs($this->admin())->get('/storage/'.$path)->assertForbidden();
    }

    public function test_chatbot_hanya_menyebut_produk_database_dan_bersih_dari_markdown(): void
    {
        config(['ai.google.api_key' => null]);

        $replyLokal = $this->actingAs($this->buyer())
            ->postJson('/api/ai/chat', ['message' => 'rekomendasi keripik singkong'])
            ->assertOk()
            ->json('reply');

        $this->assertStringContainsString('Keripik Singkong', $replyLokal);
        $this->assertStringNotContainsString('**', $replyLokal);

        // Saat API AI aktif, penanda Markdown dari model dibersihkan.
        config(['ai.google.api_key' => 'uji-kunci']);
        \Illuminate\Support\Facades\Http::fake([
            '*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [['content' => ['parts' => [['text' => "**Keripik Singkong** tersedia di toko."]]]]],
            ]),
        ]);

        $replyAi = $this->actingAs($this->buyer())
            ->postJson('/api/ai/chat', ['message' => 'ada keripik?'])
            ->assertOk()
            ->json('reply');

        $this->assertStringContainsString('Keripik Singkong', $replyAi);
        $this->assertStringNotContainsString('**', $replyAi);
    }

    public function test_chatbot_tampil_dan_bisa_dipakai_tanpa_login(): void
    {
        config(['ai.google.api_key' => null]);

        // Pengunjung yang belum masuk tetap melihat tombol chatbot di beranda.
        $this->get('/')->assertOk()->assertSee('id="zyura-ai-fab"', false);

        // Dan endpoint chat bisa dipanggil tanpa login.
        $reply = $this->postJson('/api/ai/chat', ['message' => 'rekomendasi keripik singkong'])
            ->assertOk()
            ->json('reply');

        $this->assertStringContainsString('Keripik Singkong', $reply);
    }

    public function test_rekomendasi_tidak_menampilkan_produk_yang_stoknya_habis(): void
    {
        $service = app(RecommendationService::class);
        $pivot = Product::where('slug', 'keripik-singkong')->firstOrFail();
        $sale = Product::where('slug', 'sale-pisang')->firstOrFail();

        // Kosongkan seluruh etalase produk sale-pisang.
        ResellerProduct::where('product_id', $sale->id)->update(['stock_available' => 0]);

        $mirip = $service->forProduct($pivot, 20);
        $this->assertFalse($mirip->contains('id', $sale->id));

        $cari = $service->forQuery('sale pisang', 20);
        $this->assertFalse($cari->contains('id', $sale->id));

        // Produk yang masih berstok tetap bisa direkomendasikan.
        $this->assertTrue($service->forQuery('keripik singkong', 20)->contains('id', $pivot->id));
    }

    public function test_halaman_galat_berbahasa_indonesia_tersedia(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->actingAs($this->buyer())->get('/admin')->assertForbidden()->assertSee('Akses ditolak');

        $this->assertTrue(View::exists('errors.403'));
        $this->assertTrue(View::exists('errors.404'));
        $this->assertTrue(View::exists('errors.500'));
        $this->view('errors.500')->assertSee('Terjadi gangguan di server');
    }

    public function test_tautan_email_ke_alamat_publik_dan_tautan_notifikasi_relatif(): void
    {
        $this->assertSame(
            'https://zyura01store.web.id/akun/pesanan/ZYR-1',
            public_email_url('http://127.0.0.1:8001/akun/pesanan/ZYR-1')
        );
        $this->assertSame('/akun/pesanan/ZYR-1', relative_url('http://localhost:8001/akun/pesanan/ZYR-1'));

        Mail::fake();
        $buyer = $this->buyer();
        app(NotificationService::class)->passwordChanged($buyer);

        $notif = $buyer->notifications()->latest('id')->firstOrFail();
        $this->assertSame('/akun/profil', $notif->link);

        Mail::assertSent(ZyuraMail::class, function (ZyuraMail $mail): bool {
            return str_starts_with((string) $mail->actionUrl, 'https://zyura01store.web.id/');
        });
    }
}
