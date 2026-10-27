<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\IpaymuService;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = [], array $storeOverrides = []): Product
    {
        $parent = Category::firstOrCreate(
            ['slug' => 'food-beverages'],
            ['name' => 'Food & Beverages', 'sort_order' => 1]
        );

        $category = Category::firstOrCreate(
            ['slug' => 'food-beverages-snack'],
            ['name' => 'Snack', 'parent_id' => $parent->id, 'sort_order' => 1]
        );

        $seller = User::factory()->create(['role' => User::ROLE_SELLER]);

        $store = Store::create(array_merge([
            'user_id' => $seller->id,
            'name' => 'Toko Uji',
            'slug' => 'toko-uji-'.uniqid(),
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'status' => 'active',
        ], $storeOverrides));

        $product = Product::create(array_merge([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Kripik Uji',
            'slug' => 'kripik-uji-'.uniqid(),
            'price' => 50000,
            'stock' => 10,
            'is_active' => true,
            'rating' => 4.8,
            'sold_count' => 12,
        ], $overrides));

        $product->images()->create(['path' => 'assets/img/products/p01.jpg', 'sort_order' => 1]);

        return $product;
    }

    private function customer(): User
    {
        return User::factory()->create([
            'name' => 'Pembeli Uji',
            'email' => 'pembeli@example.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_homepage_renders_all_marketplace_sections(): void
    {
        $this->makeProduct();

        $this->get('/')
            ->assertOk()
            ->assertSee('Katalog Pilihan')
            ->assertSee('Hampers Lebaran')
            ->assertSee('Ada Yang Baru, Nih')
            ->assertSee('Yang Mungkin Kamu Suka')
            ->assertSee('Rekomendasi Toko')
            ->assertSee('Daftar Toko Gratis');
    }

    public function test_catalog_filters_by_category_and_location(): void
    {
        $this->makeProduct(['name' => 'Produk Surabaya'], ['province' => 'Jawa Timur', 'city' => 'Surabaya']);
        $this->makeProduct(['name' => 'Produk Denpasar'], ['province' => 'Bali', 'city' => 'Denpasar']);

        $this->get('/produk?province=Bali')
            ->assertOk()
            ->assertSee('Produk Denpasar')
            ->assertDontSee('Produk Surabaya');

        $this->get('/produk?sub=food-beverages-snack')
            ->assertOk()
            ->assertSee('Produk Surabaya')
            ->assertSee('Produk Denpasar');
    }

    public function test_guest_is_redirected_from_account_pages(): void
    {
        $this->get('/akun')->assertRedirect('/login');
        $this->get('/akun/profil')->assertRedirect('/login');
    }

    public function test_login_requires_captcha_and_valid_credentials(): void
    {
        config(['smexpo.turnstile.site_key' => null, 'smexpo.turnstile.secret_key' => null]);
        $user = $this->customer();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('captcha');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'captcha' => '1',
        ])->assertRedirect('/akun');

        $this->assertAuthenticatedAs($user);
    }

    public function test_profile_update_keeps_email_readonly_and_accepts_small_avatar(): void
    {
        Storage::fake('public');
        $user = $this->customer();

        $this->actingAs($user)
            ->post('/akun/profil', [
                'name' => 'Nama Baru',
                'email' => 'hacker@example.test',
                'phone' => '081234567890',
                'gender' => 'female',
                'birth_date' => '1995-05-01',
                'avatar' => UploadedFile::fake()->createWithContent('avatar.png', $this->png(300, 300)),
            ])
            ->assertRedirect('/akun/profil')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('pembeli@example.test', $user->email);
        $this->assertSame('female', $user->gender);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_turnstile_service_verifies_token_only_when_configured(): void
    {
        $service = app(TurnstileService::class);

        config(['smexpo.turnstile.site_key' => null, 'smexpo.turnstile.secret_key' => null]);
        $this->assertFalse($service->enabled());
        $this->assertTrue($service->verify(null));

        config(['smexpo.turnstile.site_key' => 'site-key', 'smexpo.turnstile.secret_key' => 'secret-key']);
        $this->assertTrue($service->enabled());

        Http::fake(fn ($request) => Http::response([
            'success' => ($request['response'] ?? null) === 'valid-token',
        ]));

        $this->assertTrue($service->verify('valid-token'));
        $this->assertFalse($service->verify('invalid-token'));
        $this->assertFalse($service->verify(null));
    }

    public function test_google_login_without_credentials_shows_helpful_error(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get('/auth/google/redirect')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
    }

    public function test_google_login_uses_the_ngrok_host_for_its_callback(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8001/auth/google/callback',
        ]);

        $response = $this->get('https://smexpo.ngrok-free.app/auth/google/redirect');

        $location = parse_url($response->headers->get('Location'));
        parse_str($location['query'] ?? '', $query);

        $response->assertRedirect();
        $this->assertSame('https://smexpo.ngrok-free.app/auth/google/callback', $query['redirect_uri'] ?? null);
    }

    public function test_google_login_keeps_the_configured_callback_for_non_local_non_ngrok_hosts(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'https://login.example.test/auth/google/callback',
        ]);

        $response = $this->get('https://preview.example.test/auth/google/redirect');

        $location = parse_url($response->headers->get('Location'));
        parse_str($location['query'] ?? '', $query);

        $response->assertRedirect();
        $this->assertSame('https://login.example.test/auth/google/callback', $query['redirect_uri'] ?? null);
    }

    public function test_avatar_larger_than_300_pixels_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->customer();

        $this->actingAs($user)
            ->from('/akun/profil')
            ->post('/akun/profil', [
                'name' => 'Nama Baru',
                'avatar' => UploadedFile::fake()->createWithContent('too-wide.png', $this->png(400, 300)),
            ])
            ->assertRedirect('/akun/profil')
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
    }

    public function test_avatar_over_one_megabyte_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->customer();

        $this->actingAs($user)
            ->from('/akun/profil')
            ->post('/akun/profil', [
                'name' => 'Nama Baru',
                'avatar' => UploadedFile::fake()->createWithContent('big.png', $this->png(300, 300, 1_100_000)),
            ])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
    }

    public function test_avatar_must_be_jpg_or_png(): void
    {
        Storage::fake('public');
        $user = $this->customer();

        $this->actingAs($user)
            ->from('/akun/profil')
            ->post('/akun/profil', [
                'name' => 'Nama Baru',
                'avatar' => UploadedFile::fake()->createWithContent('avatar.gif', 'GIF89a'.str_repeat("\0", 64)),
            ])
            ->assertSessionHasErrors('avatar');
    }

    public function test_order_state_machine_only_allows_valid_transitions(): void
    {
        $product = $this->makeProduct();
        $customer = $this->customer();
        $address = Address::create([
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'recipient_name' => $customer->name,
            'phone' => '081234567890',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'postal_code' => '60111',
            'address' => 'Jl. Uji No. 1',
            'is_primary' => true,
        ]);

        $order = Order::create([
            'order_number' => Order::generateNumber(),
            'user_id' => $customer->id,
            'store_id' => $product->store_id,
            'status' => Order::PENDING_PAYMENT,
            'subtotal' => 50000,
            'shipping_cost' => 18000,
            'total' => 68000,
            'payment_method' => 'BRIVA',
            'payment_channel' => 'BRIVA',
            'va_number' => '8888812345678901',
            'courier' => 'Gojek',
            'courier_service' => 'Instant',
            'shipping_address' => $address->toShippingArray(),
        ]);

        $this->assertFalse($order->transitionTo(Order::SHIPPED));
        $this->assertTrue($order->transitionTo(Order::WAITING_CONFIRMATION, 'Bayar', 'customer'));
        $this->assertSame(Order::WAITING_CONFIRMATION, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertTrue($order->transitionTo(Order::CANCELLED, 'Batal', 'customer'));
        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
    }

    public function test_checkout_creates_order_clears_cart_and_reduces_stock(): void
    {
        $product = $this->makeProduct(['stock' => 10]);
        $customer = $this->customer();
        $address = Address::create([
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'recipient_name' => $customer->name,
            'phone' => '081234567890',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'postal_code' => '60111',
            'address' => 'Jl. Uji No. 1',
            'is_primary' => true,
        ]);

        $cart = Cart::forUser($customer);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($customer)
            ->post('/checkout', [
                'address_id' => $address->id,
                'payment_method' => 'BRIVA',
                'courier' => 'jne',
                'notes' => 'Tes checkout',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'status' => Order::PENDING_PAYMENT,
            'payment_method' => 'BRIVA',
            'total' => 112000,
            'shipping_cost' => 12000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->assertSame(0, $cart->items()->count());
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_customer_can_open_a_store_once(): void
    {
        $customer = $this->customer();

        $payload = [
            'name' => 'Toko Baru Uji',
            'description' => 'Menjual produk lokal berkualitas dari Surabaya.',
            'phone' => '081234567890',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'address' => 'Jl. Uji No. 10, Surabaya',
            'postal_code' => '60111',
        ];

        $this->actingAs($customer)->post('/daftar-toko', $payload)->assertRedirect();

        $this->assertSame(User::ROLE_SELLER, $customer->fresh()->role);
        $this->assertDatabaseHas('stores', ['user_id' => $customer->id, 'name' => 'Toko Baru Uji']);

        $this->actingAs($customer->fresh())->post('/daftar-toko', $payload)->assertRedirect();
        $this->assertSame(1, Store::where('user_id', $customer->id)->count());
    }

    /**
     * Callback ASLI iPaymu sandbox (TrxID 244828, direkam dari simulator
     * https://sandbox.ipaymu.com/send-notify) beserta signature yang dikirim
     * iPaymu. Nilai kosong ikut dikirim sebagai string kosong persis seperti
     * perilaku iPaymu; Laravel mengubahnya menjadi null sebelum diverifikasi.
     */
    private function ipaymuCallbackPayload(): array
    {
        return [
            'trx_id' => '244828',
            'sid' => 'SMX-261026-33872',
            'reference_id' => 'SMX-261026-33872',
            'status' => 'berhasil',
            'status_code' => '1',
            'sub_total' => '0',
            'total' => '0',
            'amount' => '0',
            'fee' => '0',
            'paid_off' => '0',
            'created_at' => '2026-10-26 17:29:52',
            'expired_at' => '2026-10-27 17:29:52',
            'paid_at' => '2026-10-26 17:30:12',
            'settlement_status' => 'settled',
            'transaction_status_code' => '1',
            'is_escrow' => '0',
            'system_notes' => 'Sandbox notify',
            'via' => 'qris',
            'channel' => 'qris',
            'payment_no' => '',
            'buyer_name' => '',
            'buyer_email' => '',
            'buyer_phone' => '',
            'url' => 'https://aluminum-viability-crispy.ngrok-free.dev/checkout/ipaymu/notify',
        ];
    }

    private function pendingOrderWithNumber(string $number): Order
    {
        $product = $this->makeProduct();
        $customer = $this->customer();

        return Order::create([
            'order_number' => $number,
            'user_id' => $customer->id,
            'store_id' => $product->store_id,
            'status' => Order::PENDING_PAYMENT,
            'subtotal' => 24000,
            'shipping_cost' => 12000,
            'total' => 36000,
            'payment_method' => 'BRIVA',
            'payment_channel' => 'BRI',
            'va_number' => '8888812345678901',
            'courier' => 'JNE',
            'courier_service' => 'Reguler',
            'shipping_address' => ['recipient_name' => 'Pembeli Uji', 'phone' => '081234567890'],
        ]);
    }

    public function test_ipaymu_callback_with_real_signature_marks_order_paid(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261026-33872');

        $this->post('/checkout/ipaymu/notify', $this->ipaymuCallbackPayload(), [
            'X-Signature' => '9ddadc3b171ed85dd43994c00516def4eabf0b8d6cee1e16fec02ea87e64940b',
        ])->assertOk();

        $order->refresh();

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(244828, (int) $order->ipaymu_transaction_id);
        $this->assertSame('QRIS', $order->payment_method);
    }

    public function test_ipaymu_callback_rejects_tampered_signature(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261026-33872');
        $payload = $this->ipaymuCallbackPayload();
        $payload['amount'] = '99';

        $this->post('/checkout/ipaymu/notify', $payload, [
            'X-Signature' => '9ddadc3b171ed85dd43994c00516def4eabf0b8d6cee1e16fec02ea87e64940b',
        ])->assertStatus(400);

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_ipaymu_callback_is_idempotent_for_duplicate_notifications(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261026-33872');
        $headers = ['X-Signature' => '9ddadc3b171ed85dd43994c00516def4eabf0b8d6cee1e16fec02ea87e64940b'];

        $this->post('/checkout/ipaymu/notify', $this->ipaymuCallbackPayload(), $headers)->assertOk();
        $this->post('/checkout/ipaymu/notify', $this->ipaymuCallbackPayload(), $headers)->assertOk();

        $order->refresh();

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->status);
        $this->assertSame(1, $order->histories()->count());
    }

    /**
     * GET ke endpoint notify (dibuka browser / dicek dari dashboard) tidak
     * boleh melempar 405 Method Not Allowed, dan tentu tidak boleh
     * mengubah status pesanan tanpa signature.
     */
    public function test_ipaymu_notify_endpoint_accepts_get_probe_without_changing_status(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261027-GETPR');

        $this->get('/checkout/ipaymu/notify')->assertOk();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    /**
     * POST /payment tidak mengembalikan TransactionId, sehingga halaman kembali
     * harus bisa memeriksa status memakai SessionId (UUID). Tanpa ini,
     * pembayaran yang dikonfirmasi lewat simulator tidak pernah tercatat.
     */
    public function test_return_page_confirms_payment_via_session_id_when_transaction_id_missing(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
            'ipaymu.base_url' => 'https://sandbox.ipaymu.com/api/v2',
        ]);

        Http::fake([
            'sandbox.ipaymu.com/*' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Message' => 'success',
                'Data' => [
                    'TransactionId' => 245100,
                    'ReferenceId' => 'SMX-261027-SESS01',
                    'Status' => 1,
                    'StatusDesc' => 'Berhasil',
                    'PaidStatus' => 'paid',
                    'TypeDesc' => 'QRIS',
                ],
            ]),
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261027-SESS01');
        $order->forceFill([
            'ipaymu_session_id' => '5fbfa24b-ddb2-4aeb-b81c-1d02d75bb06c',
            'ipaymu_transaction_id' => null,
        ])->save();

        $this->actingAs($order->user)
            ->get('/checkout/pembayaran/kembali/'.$order->id)
            ->assertRedirect();

        $order->refresh();

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(245100, (int) $order->ipaymu_transaction_id);
        $this->assertSame('QRIS', $order->payment_method);

        // Pastikan lookup benar-benar memakai SessionId, bukan TransactionId kosong.
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/transaction')
                && ($request->data()['transactionId'] ?? null) === '5fbfa24b-ddb2-4aeb-b81c-1d02d75bb06c';
        });
    }

    public function test_ipaymu_create_payment_sends_buyer_data_and_expiry(): void
    {
        config([
            'ipaymu.va' => '0000008237166905',
            'ipaymu.api_key' => 'SANDBOXA2179D5C-461B-4910-817A-1D31E4B74A3E',
            'ipaymu.base_url' => 'https://sandbox.ipaymu.com/api/v2',
            'ipaymu.expired' => 12,
        ]);

        Http::fake([
            'sandbox.ipaymu.com/*' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Message' => 'Success',
                'Data' => [
                    'SessionID' => 'sesi-uji',
                    'Url' => 'https://sandbox-payment.ipaymu.com/#/sesi-uji',
                ],
            ]),
        ]);

        $order = $this->pendingOrderWithNumber('SMX-261026-TES01');
        $order->items()->create([
            'product_id' => Product::first()->id,
            'product_name' => 'Kripik Uji',
            'price' => 50000,
            'quantity' => 1,
            'subtotal' => 50000,
        ]);

        $order->forceFill([
            'shipping_address' => [
                'recipient_name' => 'Pembeli Uji',
                'phone' => '0812-3456-7890',
            ],
        ])->save();

        $result = app(IpaymuService::class)->createPayment(
            $order->fresh(),
            'https://contoh.test/kembali',
            'https://contoh.test/batal',
            'https://contoh.test/notify',
        );

        $this->assertSame('sesi-uji', $result['session_id']);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $body['buyerName'] === 'Pembeli Uji'
                && $body['buyerEmail'] === 'pembeli@example.test'
                && $body['buyerPhone'] === '081234567890'
                && $body['expired'] === 12
                && $body['expiredType'] === 'hours'
                && $body['referenceId'] === 'SMX-261026-TES01'
                && $body['price'] === [50000, 12000]
                && $body['qty'] === [1, 1];
        });
    }

    /**
     * Membuat PNG valid tanpa membutuhkan ekstensi GD.
     */
    private function png(int $width, int $height, int $padding = 0): string
    {
        $raw = '';

        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00".str_repeat("\xff\xff\xff", $width);
        }

        $chunks = $this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0));
        $chunks .= $this->pngChunk('IDAT', gzcompress($raw, 9));

        if ($padding > 0) {
            $chunks .= $this->pngChunk('tEXt', "pad\x00".str_repeat('a', $padding));
        }

        $chunks .= $this->pngChunk('IEND', '');

        return "\x89PNG\r\n\x1a\n".$chunks;
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
