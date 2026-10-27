<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-UJI123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => self::SERVER_KEY,
            'midtrans.is_production' => false,
            'midtrans.snap_url' => null,
            'midtrans.api_url' => null,
            'payment.driver' => 'auto',
            'payment.demo' => true,
        ]);
    }

    /**
     * Pesanan uji: subtotal 30.000 + ongkir 6.000 = 36.000.
     */
    private function makeOrder(): Order
    {
        $seller = User::factory()->create(['role' => User::ROLE_SELLER]);

        $store = Store::create([
            'user_id' => $seller->id,
            'name' => 'Toko Midtrans',
            'slug' => 'toko-midtrans-'.uniqid(),
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'status' => 'active',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'uji-midtrans'],
            ['name' => 'Uji Midtrans', 'sort_order' => 1]
        );

        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produk Midtrans',
            'slug' => 'produk-midtrans-'.uniqid(),
            'price' => 30000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'name' => 'Pembeli Midtrans',
            'email' => 'pembeli-midtrans@example.test',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $order = Order::create([
            'order_number' => 'SMX-'.now()->format('ymd').'-'.strtoupper(uniqid()),
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'status' => Order::PENDING_PAYMENT,
            'subtotal' => 30000,
            'shipping_cost' => 6000,
            'total' => 36000,
            'payment_method' => 'BRIVA',
            'payment_channel' => 'BRI',
            'va_number' => '8888800000000001',
            'courier' => 'JNE',
            'courier_service' => 'Reguler',
            'shipping_address' => [
                'recipient_name' => 'Pembeli Midtrans',
                'phone' => '081234567890',
                'address' => 'Jl. Uji No. 1',
                'district' => 'Wonokromo',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'postal_code' => '60243',
            ],
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Produk Midtrans',
            'price' => 30000,
            'quantity' => 1,
            'subtotal' => 30000,
        ]);

        return $order->fresh();
    }

    private function notification(Order $order, array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => $order->midtrans_order_id ?: $order->order_number,
            'status_code' => '200',
            'gross_amount' => '36000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-trx-1',
            'fraud_status' => 'accept',
        ], $overrides);

        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY);

        return $payload;
    }

    public function test_pay_button_creates_snap_transaction_and_redirects(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
            ], 201),
        ]);

        $order = $this->makeOrder();

        $this->actingAs($order->user)
            ->get('/checkout/pembayaran/'.$order->id)
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123');

        $order->refresh();

        $this->assertNotNull($order->midtrans_order_id);
        $this->assertSame('snap-token-123', $order->midtrans_token);
        $this->assertStringStartsWith($order->order_number.'-', $order->midtrans_order_id);

        Http::assertSent(function ($request) use ($order) {
            $body = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
                && $body['transaction_details']['order_id'] === $order->midtrans_order_id
                && $body['transaction_details']['gross_amount'] === 36000
                && $body['customer_details']['email'] === 'pembeli-midtrans@example.test'
                // 30.000 + 6.000 ongkir harus sama dengan gross_amount.
                && array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $body['item_details'])) === 36000;
        });
    }

    public function test_valid_settlement_notification_marks_order_paid(): void
    {
        Http::fake();

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => $order->order_number.'-ABCD'])->save();

        $this->postJson('/checkout/midtrans/notify', $this->notification($order))
            ->assertOk()
            ->assertJson(['status' => 'OK']);

        $order->refresh();

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('QRIS', $order->payment_channel);
        $this->assertSame('QRIS', $order->payment_method);
    }

    public function test_notification_with_wrong_signature_is_rejected(): void
    {
        Http::fake();

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => $order->order_number.'-ABCD'])->save();

        $payload = $this->notification($order);
        $payload['signature_key'] = str_repeat('0', 128);

        $this->postJson('/checkout/midtrans/notify', $payload)->assertStatus(401);

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_pending_notification_keeps_order_unpaid(): void
    {
        Http::fake();

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => $order->order_number.'-ABCD'])->save();

        $this->postJson('/checkout/midtrans/notify', $this->notification($order, [
            'transaction_status' => 'pending',
        ]))->assertOk();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_denied_notification_keeps_order_unpaid(): void
    {
        Http::fake();

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => $order->order_number.'-ABCD'])->save();

        $this->postJson('/checkout/midtrans/notify', $this->notification($order, [
            'transaction_status' => 'deny',
            'status_code' => '202',
        ]))->assertOk();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_notification_with_different_amount_is_ignored(): void
    {
        Http::fake();

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => $order->order_number.'-ABCD'])->save();

        $this->postJson('/checkout/midtrans/notify', $this->notification($order, [
            'gross_amount' => '1000.00',
        ]))->assertOk();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_finish_page_confirms_status_through_midtrans_api(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => 'SMX-STATUS-CHECK',
                'status_code' => '200',
                'gross_amount' => '36000.00',
                'transaction_status' => 'settlement',
                'payment_type' => 'gopay',
                'fraud_status' => 'accept',
                'va_numbers' => [],
            ], 200),
        ]);

        $order = $this->makeOrder();
        $order->forceFill(['midtrans_order_id' => 'SMX-STATUS-CHECK'])->save();

        $this->actingAs($order->user)
            ->get('/checkout/midtrans/selesai/'.$order->id)
            ->assertRedirect('/akun/pesanan/'.$order->id);

        $order->refresh();

        $this->assertSame(Order::WAITING_CONFIRMATION, $order->status);
        $this->assertSame('GOPAY', $order->payment_channel);
    }

    public function test_order_page_shows_midtrans_panel_instead_of_ipaymu(): void
    {
        Http::fake();

        $order = $this->makeOrder();

        $response = $this->actingAs($order->user)->get('/akun/pesanan/'.$order->id);

        $response->assertOk()
            ->assertSee('Pembayaran aman via Midtrans')
            ->assertSee('Mode Sandbox Midtrans')
            ->assertDontSee('Pembayaran aman via iPaymu')
            ->assertSee('Simulasikan pembayaran');
    }

    public function test_demo_simulation_is_blocked_when_demo_mode_is_off(): void
    {
        config(['payment.demo' => false]);

        $order = $this->makeOrder();

        $this->actingAs($order->user)
            ->post('/akun/pesanan/'.$order->id.'/bayar')
            ->assertRedirect();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_gateway_falls_back_to_manual_when_no_keys_are_configured(): void
    {
        config([
            'midtrans.server_key' => null,
            'ipaymu.va' => null,
            'ipaymu.api_key' => null,
            'payment.driver' => 'auto',
        ]);

        $gateway = app(\App\Services\PaymentGateway::class);

        $this->assertSame(\App\Services\PaymentGateway::MANUAL, $gateway->active());
    }
}
