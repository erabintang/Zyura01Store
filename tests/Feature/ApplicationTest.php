<?php

namespace Tests\Feature;

use App\Models\BakulProfile;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ResellerProduct;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji asap (smoke test) untuk arsitektur yang dipakai sekarang:
 * super_admin / mitra / bakul / pembeli.
 *
 * Fokusnya tiga hal yang paling mahal bila rusak:
 *  - halaman publik & panel utama masih merender,
 *  - autentikasi dan pembatasan peran bekerja,
 *  - alur keranjang → checkout memotong stok dengan benar.
 */
class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function user(string $email): User
    {
        return User::findByEmail($email) ?? $this->fail("Akun {$email} tidak ada di seeder.");
    }

    public function test_halaman_publik_merender(): void
    {
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $category = Category::query()->firstOrFail();
        $umkm = UmkmProfile::query()->where('status', 'active')->firstOrFail();
        $bakul = BakulProfile::query()->where('status', 'active')->firstOrFail();

        $urls = [
            '/',
            '/produk',
            '/produk/'.$product->slug,
            '/kategori/'.$category->slug,
            '/umkm/'.$umkm->slug,
            '/toko/'.$bakul->slug,
            '/tentang',
            '/cara-kerja',
            '/syarat-ketentuan',
            '/gabung-bakul',
            '/keranjang',
            '/masuk',
            '/daftar',
            '/mitra/daftar',
            '/gabung-bakul/daftar',
            '/admin/masuk',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pembeli_bisa_masuk_dan_membuka_panel(): void
    {
        $this->post('/masuk', [
            'login' => 'pembeli@zyura01.test',
            'password' => 'password',
        ])->assertRedirect(route('buyer.dashboard'));

        $this->assertAuthenticated();
        $this->user('pembeli@zyura01.test')->notifications()->delete();
        $this->get('/akun')->assertOk()->assertSee('data-notif-count', false);
        $this->get('/akun/pesanan')->assertOk();
        $this->get('/akun/alamat')->assertOk();
    }

    public function test_admin_hanya_bisa_masuk_lewat_halaman_admin(): void
    {
        // Jalur login umum menolak akun super_admin.
        $this->post('/masuk', [
            'login' => 'zyura01store@gmail.com',
            'password' => 'admin123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();

        $this->post('/admin/masuk', [
            'email' => 'zyura01store@gmail.com',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk();
        $this->get('/admin/basis-data')->assertOk();
    }

    public function test_pembatasan_peran_menolak_panel_lain(): void
    {
        $buyer = $this->user('pembeli@zyura01.test');

        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($buyer)->get('/mitra')->assertForbidden();
        $this->actingAs($buyer)->get('/bakul')->assertForbidden();
    }

    public function test_mitra_dan_bakul_membuka_panelnya(): void
    {
        $this->actingAs($this->user('mitra@zyura01.test'))->get('/mitra')->assertOk();

        $bakul = $this->user('bakul@zyura01.test');

        $this->actingAs($bakul)
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul')
            ->assertOk();
    }

    public function test_keranjang_dan_checkout_memotong_stok(): void
    {
        $buyer = $this->user('pembeli@zyura01.test');
        $address = $buyer->primaryAddress();

        $this->assertNotNull($address, 'Pembeli demo harus punya alamat utama.');

        $reseller = ResellerProduct::query()
            ->where('is_listed', true)
            ->where('stock_available', '>', 2)
            ->firstOrFail();

        $stokAwal = (int) $reseller->stock_available;
        $orderAwal = Order::query()->count();

        $this->actingAs($buyer)
            ->post('/keranjang/'.$reseller->id, ['quantity' => 2])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'reseller_product_id' => $reseller->id,
            'quantity' => 2,
        ]);

        $this->actingAs($buyer)
            ->post('/checkout', [
                'address_id' => $address->id,
                'courier' => 'jne',
                'notes' => 'Uji otomatis.',
                'setuju' => 1,
            ])
            ->assertRedirect();

        $this->assertSame($orderAwal + 1, Order::query()->count());
        $this->assertSame($stokAwal - 2, (int) $reseller->fresh()->stock_available);
        $this->assertDatabaseMissing('cart_items', ['reseller_product_id' => $reseller->id]);

        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertSame(Order::PENDING_PAYMENT, $order->status);
        $this->assertSame($buyer->id, $order->user_id);
        $this->assertEquals($order->subtotal + $order->shipping_cost + $order->platform_fee, $order->total);
    }

    public function test_transisi_status_pesanan_terbatas_pada_alur_sah(): void
    {
        $order = new Order(['status' => Order::PENDING_PAYMENT]);

        $this->assertTrue($order->canTransitionTo(Order::WAITING_CONFIRMATION));
        $this->assertTrue($order->canTransitionTo(Order::CANCELLED));
        $this->assertFalse($order->canTransitionTo(Order::COMPLETED));
        $this->assertFalse($order->canTransitionTo(Order::SHIPPED));

        $completed = new Order(['status' => Order::COMPLETED]);
        $this->assertSame([], Order::TRANSITIONS[$completed->status]);
    }

    /**
     * Google OAuth harus memakai origin yang benar-benar dibuka pengguna, supaya
     * lokal (127.0.0.1 / localhost:8001) dan domain tunnel sama-sama bisa login.
     * Sebelumnya GOOGLE_REDIRECT_URI yang salah (tanpa skema) dipakai apa adanya
     * untuk host non-lokal sehingga Google menolak dengan redirect_uri_mismatch.
     */
    public function test_redirect_uri_google_mengikuti_origin_yang_dibuka(): void
    {
        config([
            'services.google.client_id' => 'uji-client-id',
            'services.google.client_secret' => 'uji-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8001/auth/google/callback',
        ]);

        $targets = [
            'http://127.0.0.1:8001/auth/google?role=pembeli' => 'http://127.0.0.1:8001/auth/google/callback',
            'http://localhost:8001/auth/google?role=mitra' => 'http://localhost:8001/auth/google/callback',
            'https://zyura01store.web.id/auth/google?role=bakul' => 'https://zyura01store.web.id/auth/google/callback',
        ];

        foreach ($targets as $url => $expected) {
            $location = (string) $this->get($url)->headers->get('Location');

            $this->assertStringStartsWith('https://accounts.google.com/', $location, 'Bukan redirect OAuth untuk '.$url);

            parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

            $this->assertSame($expected, $query['redirect_uri'] ?? null, 'redirect_uri salah untuk '.$url);
        }
    }

    public function test_phpmyadmin_diarahkan_ke_index(): void
    {
        $this->get('/phpmyadmin')->assertRedirect('/phpmyadmin/index.php');
    }
}
