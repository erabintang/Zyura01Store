<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Audit menyeluruh: setiap halaman dan setiap aksi tulis diuji untuk
 * keempat peran (tamu, pembeli, penjual, admin). Tujuannya menangkap
 * halaman/aksi yang rusak sebelum aplikasi didemokan.
 */
class FeatureAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Jangan pernah memanggil API pembayaran sungguhan saat audit.
        Http::preventStrayRequests();

        $this->seed();
    }

    private function customer(): User
    {
        return User::where('email', 'customer@smexpo.test')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@smexpo.com')->firstOrFail();
    }

    private function assertPageOk(string $url): void
    {
        $response = $this->get($url);

        $this->assertSame(
            200,
            $response->status(),
            'Halaman '.$url.' gagal (HTTP '.$response->status().'): '.substr((string) $response->getContent(), 0, 400)
        );
    }

    public function test_every_guest_page_renders(): void
    {
        $product = Product::query()->active()->firstOrFail();
        $store = Store::where('status', 'active')->firstOrFail();
        $video = Video::firstOrFail();

        $urls = [
            '/',
            '/produk',
            '/produk?q=madu',
            '/produk?category=body-health-care',
            '/produk?category=body-health-care&sub=body-health-care-kesehatan-herbal',
            '/produk?province=Jawa+Timur&city=Surabaya',
            '/produk?sort=newest',
            '/produk?sort=price_low',
            '/produk?sort=price_high',
            '/produk?sort=popular',
            '/produk?hampers=1',
            '/produk?min=50000&max=200000',
            '/produk/'.$product->slug,
            '/toko',
            '/toko?q=Uwais',
            '/toko?province=Bali',
            '/toko?sort=az',
            '/toko/'.$store->slug,
            '/video/'.$video->id,
            '/tentang',
            '/bantuan',
            '/syarat-ketentuan',
            '/login',
            '/register',
            '/keranjang',
        ];

        foreach ($urls as $url) {
            $this->assertPageOk($url);
        }
    }

    public function test_every_customer_page_renders(): void
    {
        $customer = $this->customer();

        $product = Product::query()->active()->where('stock', '>', 0)->firstOrFail();
        $this->actingAs($customer)->post('/keranjang/'.$product->slug, ['quantity' => 1]);

        $order = $customer->orders()->latest()->firstOrFail();
        $conversation = $customer->conversations()->firstOrFail();

        $this->actingAs($customer);

        $urls = [
            '/keranjang',
            '/checkout',
            '/checkout/sukses/'.$order->id,
            '/daftar-toko',
            '/akun',
            '/akun/profil',
            '/akun/ubah-password',
            '/akun/rekening',
            '/akun/alamat',
            '/akun/wishlist',
            '/akun/pesanan',
            '/akun/pesanan?status=pending_payment',
            '/akun/pesanan/'.$order->id,
            '/akun/kotak-masuk/chat',
            '/akun/kotak-masuk/chat/'.$conversation->id,
            '/akun/kotak-masuk/ulasan',
            '/akun/hapus-akun',
        ];

        foreach ($urls as $url) {
            $this->assertPageOk($url);
        }
    }

    public function test_payment_pages_respond_without_calling_the_gateway(): void
    {
        $customer = $this->customer();
        $order = $customer->orders()->where('status', Order::PENDING_PAYMENT)->firstOrFail();

        $this->actingAs($customer);

        // Pembuatan sesi iPaymu dan halaman kembali harus tetap memberi
        // respons redirect walau gateway tidak dapat dihubungi.
        $this->get('/checkout/pembayaran/'.$order->id)->assertRedirect();
        $this->get('/checkout/pembayaran/kembali/'.$order->id)->assertRedirect();
    }

    public function test_customer_cart_wishlist_address_bank_and_chat_actions_work(): void
    {
        $customer = $this->customer();
        $product = Product::query()->active()->where('stock', '>', 2)->firstOrFail();

        // Keranjang: tambah, ubah, hapus.
        $this->actingAs($customer)->post('/keranjang/'.$product->slug, ['quantity' => 2])
            ->assertRedirect();

        $item = $customer->fresh()->cart->items()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(2, (int) $item->quantity);

        $this->actingAs($customer)->patch('/keranjang/item/'.$item->id, ['quantity' => 3])
            ->assertRedirect();
        $this->assertSame(3, (int) $item->fresh()->quantity);

        $this->actingAs($customer)->delete('/keranjang/item/'.$item->id)->assertRedirect();
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);

        // Wishlist: tambah lalu hapus.
        $this->actingAs($customer)->post('/akun/wishlist/'.$product->slug)->assertRedirect();
        $this->assertDatabaseHas('wishlists', ['user_id' => $customer->id, 'product_id' => $product->id]);

        $this->actingAs($customer)->delete('/akun/wishlist/'.$product->slug)->assertRedirect();
        $this->assertDatabaseMissing('wishlists', ['user_id' => $customer->id, 'product_id' => $product->id]);

        // Alamat: buat, ubah, jadikan utama, hapus.
        $this->actingAs($customer)->post('/akun/alamat', [
            'label' => 'Gudang',
            'recipient_name' => 'Rania Putri',
            'phone' => '081298765432',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Wonokromo',
            'postal_code' => '60243',
            'address' => 'Jl. Uji Audit No. 10',
            'is_primary' => 1,
        ])->assertRedirect();

        $address = $customer->addresses()->where('label', 'Gudang')->firstOrFail();

        // Alamat baru yang dicentang "utama" harus benar-benar menjadi satu-satunya utama.
        $this->assertTrue((bool) $address->is_primary);
        $this->assertSame(1, $customer->addresses()->where('is_primary', true)->count());

        $this->actingAs($customer)->put('/akun/alamat/'.$address->id, [
            'label' => 'Gudang Utama',
            'recipient_name' => 'Rania Putri',
            'phone' => '081298765432',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Wonokromo',
            'postal_code' => '60243',
            'address' => 'Jl. Uji Audit No. 11',
            'is_primary' => 1,
        ])->assertRedirect();

        $this->assertTrue((bool) $address->fresh()->is_primary);
        $this->assertSame(1, $customer->addresses()->where('is_primary', true)->count(), 'Hanya satu alamat utama yang boleh aktif.');

        $this->actingAs($customer)->patch('/akun/alamat/'.$address->id.'/utama')->assertRedirect();

        $this->actingAs($customer)->delete('/akun/alamat/'.$address->id)->assertRedirect();
        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);

        // Rekening bank: tambah lalu hapus.
        $this->actingAs($customer)->post('/akun/rekening', [
            'bank_name' => 'Mandiri',
            'account_number' => '1234567890',
            'account_holder' => 'rania putri',
        ])->assertRedirect();

        $bank = $customer->bankAccounts()->where('bank_name', 'Mandiri')->firstOrFail();
        $this->assertSame('RANIA PUTRI', $bank->account_holder);

        $this->actingAs($customer)->delete('/akun/rekening/'.$bank->id)->assertRedirect();
        $this->assertDatabaseMissing('bank_accounts', ['id' => $bank->id]);

        // Chat: mulai percakapan baru dan kirim pesan.
        $store = Store::where('status', 'active')->firstOrFail();
        $this->actingAs($customer)->post('/chat/'.$store->slug, [
            'message' => 'Halo, apakah produk ready?',
        ])->assertRedirect();

        $conversation = Conversation::where('user_id', $customer->id)->where('store_id', $store->id)->firstOrFail();

        $this->actingAs($customer)->post('/akun/kotak-masuk/chat/'.$conversation->id, [
            'body' => 'Pesan audit uji coba.',
        ])->assertRedirect();

        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Pesan audit uji coba.']);
    }

    public function test_order_flow_from_cancel_to_review_works(): void
    {
        $customer = $this->customer();

        // Batalkan pesanan yang masih menunggu pembayaran.
        $pending = $customer->orders()->where('status', Order::PENDING_PAYMENT)->firstOrFail();
        $stockBefore = $pending->items()->first()->product->stock;

        $this->actingAs($customer)->post('/akun/pesanan/'.$pending->id.'/batal', [
            'cancel_reason' => 'Salah pilih produk.',
        ])->assertRedirect();

        $this->assertSame(Order::CANCELLED, $pending->fresh()->status);
        $this->assertSame($stockBefore + 1, $pending->items()->first()->product->fresh()->stock);

        // Pesanan dikirim -> pembeli menyelesaikan -> memberi ulasan.
        $shipped = $customer->orders()->where('status', Order::SHIPPED)->firstOrFail();

        $this->actingAs($customer)->post('/akun/pesanan/'.$shipped->id.'/selesai')->assertRedirect();
        $this->assertSame(Order::COMPLETED, $shipped->fresh()->status);

        $item = $shipped->items()->first();

        $this->actingAs($customer)->post('/akun/pesanan/'.$shipped->id.'/ulasan', [
            'product_id' => $item->product_id,
            'rating' => 5,
            'comment' => 'Ulasan audit otomatis.',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'order_id' => $shipped->id,
            'product_id' => $item->product_id,
            'user_id' => $customer->id,
            'rating' => 5,
        ]);
    }

    public function test_customer_can_pay_with_simulation_and_open_a_store(): void
    {
        $customer = $this->customer();
        $order = $customer->orders()->where('status', Order::PENDING_PAYMENT)->firstOrFail();

        // Jalur simulasi VA (tanpa gateway) harus tetap bisa menyelesaikan pembayaran.
        $this->actingAs($customer)->post('/akun/pesanan/'.$order->id.'/bayar')->assertRedirect();
        $this->assertSame(Order::WAITING_CONFIRMATION, $order->fresh()->status);

        // Buka toko: pembeli menjadi penjual.
        $this->actingAs($customer)->post('/daftar-toko', [
            'name' => 'Toko Audit Nusantara',
            'description' => 'Toko hasil audit otomatis dengan deskripsi memadai untuk lolos validasi.',
            'phone' => '081298765432',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'address' => 'Jl. Audit Raya No. 1',
            'postal_code' => '12140',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame(User::ROLE_SELLER, $customer->role);
        $this->assertNotNull($customer->store);

        $this->actingAs($customer);
        $this->assertPageOk('/toko-saya');
        $this->assertPageOk('/toko-saya/pengaturan');
    }

    public function test_seller_panel_pages_and_actions_work(): void
    {
        $order = Order::where('status', Order::PACKING)->firstOrFail();
        $seller = $order->store->user;

        $this->actingAs($seller);

        foreach ([
            '/toko-saya',
            '/toko-saya/produk',
            '/toko-saya/produk?q=madu',
            '/toko-saya/produk/buat',
            '/toko-saya/pesanan',
            '/toko-saya/pesanan?status=packing',
            '/toko-saya/pesanan/'.$order->id,
            '/toko-saya/pengaturan',
        ] as $url) {
            $this->assertPageOk($url);
        }

        $product = $seller->store->products()->firstOrFail();
        $this->assertPageOk('/toko-saya/produk/'.$product->slug.'/edit');

        // Buat, ubah, nonaktifkan, hapus produk.
        $category = Category::firstOrFail();

        $this->actingAs($seller)->post('/toko-saya/produk', [
            'category_id' => $category->id,
            'name' => 'Produk Audit Penjual',
            'description' => 'Deskripsi produk audit yang cukup panjang untuk validasi.',
            'price' => 75000,
            'discount_price' => 65000,
            'stock' => 12,
            'weight' => 500,
            'condition' => 'baru',
            'min_order' => 1,
        ])->assertRedirect();

        $created = $seller->store->products()->where('name', 'Produk Audit Penjual')->firstOrFail();

        $this->actingAs($seller)->put('/toko-saya/produk/'.$created->slug, [
            'category_id' => $category->id,
            'name' => 'Produk Audit Penjual Revisi',
            'description' => 'Deskripsi produk audit yang sudah diperbarui dan cukup panjang.',
            'price' => 80000,
            'stock' => 9,
            'weight' => 500,
            'condition' => 'baru',
            'min_order' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $created->id, 'name' => 'Produk Audit Penjual Revisi']);

        $this->actingAs($seller)->patch('/toko-saya/produk/'.$created->slug.'/aktif')->assertRedirect();
        $this->assertFalse((bool) $created->fresh()->is_active);

        $this->actingAs($seller)->delete('/toko-saya/produk/'.$created->slug)->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $created->id]);

        // Geser status pesanan: kemas -> kirim.
        $this->actingAs($seller)->post('/toko-saya/pesanan/'.$order->id.'/proses')->assertRedirect();
        $this->assertSame(Order::SHIPPED, $order->fresh()->status);

        // Simpan pengaturan toko.
        $store = $seller->store;

        $this->actingAs($seller)->put('/toko-saya/pengaturan', [
            'name' => $store->name,
            'description' => 'Deskripsi toko yang diperbarui lewat audit otomatis dan cukup panjang.',
            'phone' => '081298765432',
            'province' => $store->province,
            'city' => $store->city,
            'address' => 'Jl. Audit Toko No. 99',
            'postal_code' => '60111',
        ])->assertRedirect();

        $this->assertSame('Jl. Audit Toko No. 99', $store->fresh()->address);
    }

    public function test_admin_panel_pages_and_actions_work(): void
    {
        $admin = $this->admin();
        $order = Order::firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($admin);

        foreach ([
            '/admin',
            '/admin/pengguna',
            '/admin/pengguna?q=Rania&role=customer',
            '/admin/pengguna/buat',
            '/admin/toko',
            '/admin/toko?q=Uwais&status=active',
            '/admin/kategori',
            '/admin/produk',
            '/admin/produk?q=madu',
            '/admin/produk/buat',
            '/admin/produk/'.$product->slug.'/edit',
            '/admin/pesanan',
            '/admin/pesanan?status=pending_payment',
            '/admin/pesanan?q=SMX',
            '/admin/pesanan/'.$order->id,
        ] as $url) {
            $this->assertPageOk($url);
        }

        // Kategori: buat, ubah, hapus.
        $this->actingAs($admin)->post('/admin/kategori', [
            'name' => 'Kategori Audit',
            'sort_order' => 99,
        ])->assertRedirect();

        $category = Category::where('name', 'Kategori Audit')->firstOrFail();

        $this->actingAs($admin)->put('/admin/kategori/'.$category->slug, [
            'name' => 'Kategori Audit Revisi',
            'sort_order' => 98,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame('Kategori Audit Revisi', $category->fresh()->name);

        $this->actingAs($admin)->delete('/admin/kategori/'.$category->fresh()->slug)->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        // Pengguna: buat, ubah peran, hapus.
        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'Pengguna Audit',
            'email' => 'audit-user@smexpo.test',
            'password' => 'rahasia123',
            'role' => 'customer',
        ])->assertRedirect();

        $created = User::where('email', 'audit-user@smexpo.test')->firstOrFail();

        $this->actingAs($admin)->patch('/admin/pengguna/'.$created->id.'/peran', ['role' => 'admin'])->assertRedirect();
        $this->assertSame(User::ROLE_ADMIN, $created->fresh()->role);

        $this->actingAs($admin)->delete('/admin/pengguna/'.$created->id)->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $created->id]);

        // Toko: ubah status dan tanda official.
        $store = Store::firstOrFail();

        $this->actingAs($admin)->patch('/admin/toko/'.$store->slug.'/status', ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $store->fresh()->status);

        $this->actingAs($admin)->patch('/admin/toko/'.$store->slug.'/status', ['status' => 'active'])->assertRedirect();

        $officialBefore = (bool) $store->is_official;

        $this->actingAs($admin)->patch('/admin/toko/'.$store->slug.'/resmi')->assertRedirect();
        $this->assertSame(! $officialBefore, (bool) $store->fresh()->is_official);

        // Produk: buat, ubah, nonaktifkan, hapus.
        $freshCategory = Category::firstOrFail();

        $this->actingAs($admin)->post('/admin/produk', [
            'store_id' => $store->id,
            'category_id' => $freshCategory->id,
            'name' => 'Produk Audit Admin',
            'description' => 'Deskripsi produk audit admin yang cukup panjang.',
            'price' => 123000,
            'stock' => 5,
            'weight' => 300,
            'condition' => 'baru',
            'min_order' => 1,
        ])->assertRedirect();

        $createdProduct = Product::where('name', 'Produk Audit Admin')->firstOrFail();

        $this->actingAs($admin)->put('/admin/produk/'.$createdProduct->slug, [
            'category_id' => $freshCategory->id,
            'name' => 'Produk Audit Admin Revisi',
            'description' => 'Deskripsi produk audit admin yang sudah diperbarui.',
            'price' => 130000,
            'stock' => 4,
            'weight' => 300,
            'condition' => 'baru',
            'min_order' => 1,
        ])->assertRedirect();

        $this->actingAs($admin)->patch('/admin/produk/'.$createdProduct->slug.'/aktif')->assertRedirect();
        $this->assertFalse((bool) $createdProduct->fresh()->is_active);

        $this->actingAs($admin)->delete('/admin/produk/'.$createdProduct->slug)->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $createdProduct->id]);
    }

    public function test_role_guards_block_foreign_data(): void
    {
        $owner = $this->customer();
        $order = $owner->orders()->firstOrFail();

        $intruder = User::factory()->create([
            'name' => 'Penyusup',
            'email' => 'penyusup@smexpo.test',
            'password' => 'password',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->actingAs($intruder)->get('/akun/pesanan/'.$order->id)->assertForbidden();
        $this->actingAs($intruder)->post('/akun/pesanan/'.$order->id.'/batal')->assertForbidden();

        $this->actingAs($intruder)->get('/admin')->assertForbidden();
        $this->actingAs($intruder)->get('/toko-saya')->assertRedirect();
        $this->actingAs($intruder)->put('/toko-saya/pengaturan', [])->assertRedirect();
    }
}
