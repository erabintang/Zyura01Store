<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PlatformFeeTransaction;
use App\Models\ResellerProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly NotificationService $notifications,
        private readonly SettlementService $settlements,
    ) {}

    /**
     * Buat pesanan dari keranjang dengan snapshot harga + validasi stok.
     * 
     * Options:
     *   - courier: string
     *   - courier_service: string
     *   - shipping_cost: float
     *   - notes: string
     *   - is_pickup_at_store: bool (true jika ambil & bayar di tempat)
     */
    public function createFromCart(User $buyer, Cart $cart, Address $address, array $options = []): Order
    {
        $items = $cart->items()->with(['product', 'resellerProduct.partnership.bakulUser', 'priceOption'])->get();

        if ($items->isEmpty()) {
            throw new \DomainException('Keranjang masih kosong.');
        }

        $bakulIds = $items->map(fn ($i) => $i->resellerProduct?->partnership?->bakul_user_id)->unique()->filter();

        if ($bakulIds->count() > 1) {
            throw new \DomainException('Satu pesanan hanya bisa berisi produk dari satu toko Bakul. Proses per toko.');
        }

        $bakulUserId = $bakulIds->first();

        if (! $bakulUserId) {
            throw new \DomainException('Produk di keranjang tidak memiliki penjual aktif.');
        }

        $umkmProfileId = $items->first()->resellerProduct?->partnership?->umkm_profile_id;

        $order = DB::transaction(function () use ($buyer, $cart, $items, $address, $options, $bakulUserId, $umkmProfileId): Order {
            $subtotal = 0.0;

            foreach ($items as $item) {
                $rp = ResellerProduct::lockForUpdate()->findOrFail($item->reseller_product_id);

                if ($rp->stock_available < $item->quantity) {
                    throw new \DomainException("Stok '{$item->product->name}' tinggal {$rp->stock_available}.");
                }

                $subtotal += (float) $item->price_at_add * $item->quantity;
            }

            $shippingCost = (float) ($options['shipping_cost'] ?? 0);
            $isPickup = (bool) ($options['is_pickup_at_store'] ?? false);
            
            // Biaya layanan admin dihitung dari nilai barang + ongkir
            $platformFee  = $this->calculatePlatformFee($subtotal + $shippingCost);

            // Total produk (yang dibayar ke Bakul/Mitra)
            // Jika pickup, ini dibayar cash di tempat
            $productTotal = $subtotal + $shippingCost;

            $order = Order::create([
                'order_number'      => Order::generateNumber(),
                'user_id'           => $buyer->id,
                'bakul_user_id'     => $bakulUserId,
                'umkm_profile_id'   => $umkmProfileId,
                'address_id'        => $address->id,
                'shipping_address'  => $address->toSnapshotArray(),
                'status'            => Order::PENDING_PAYMENT,
                'subtotal'          => $subtotal,
                'shipping_cost'     => $shippingCost,
                'platform_fee'      => $platformFee,
                'total'             => $productTotal + $platformFee,
                'courier'           => $options['courier'] ?? null,
                'courier_service'   => $options['courier_service'] ?? null,
                'is_pickup_at_store' => $isPickup,
                'notes'             => $options['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id'            => $order->id,
                    'product_id'          => $item->product_id,
                    'reseller_product_id' => $item->reseller_product_id,
                    'price_option_id'     => $item->price_option_id,
                    'product_name'        => $item->product->name,
                    'product_image'       => $item->product->imageUrl(),
                    'base_price_snapshot' => $item->product->base_price,
                    'sell_price_snapshot' => $item->price_at_add,
                    'quantity'            => $item->quantity,
                    'subtotal'            => (float) $item->price_at_add * $item->quantity,
                ]);

                $this->stock->deductBakulStock($item->resellerProduct, $item->quantity, $order->id);
            }

            Payment::create([
                'order_id'   => $order->id,
                'amount'     => $order->total,
                'status'     => 'pending',
                'expires_at' => now()->addHours(24),
            ]);

            $order->histories()->create([
                'status'     => Order::PENDING_PAYMENT,
                'note'       => 'Pesanan dibuat, menunggu pembayaran.',
                'actor_type' => 'system',
            ]);

            PlatformFeeTransaction::create([
                'order_id'           => $order->id,
                'transaction_amount' => $subtotal,
                'fee_amount'         => $platformFee,
            ]);

            $cart->items()->delete();

            return $order;
        });

        $this->notifications->orderPlaced($order);

        return $order;
    }

    /**
     * Majukan status pesanan (Bakul/Mitra/Admin).
     */
    public function advance(Order $order, string $newStatus, ?string $note = null, ?User $actor = null, ?string $tracking = null): bool
    {
        $old = $order->status;

        if ($tracking !== null && $tracking !== '') {
            $order->update(['tracking_number' => $tracking]);
        }

        if ($newStatus === Order::SHIPPED && $order->tracking_number) {
            $order->update(['shipped_at' => now()]);
        }

        $ok = DB::transaction(fn (): bool => $order->transitionTo(
            $newStatus,
            $note,
            $actor?->role ?? 'system',
            $actor?->id
        ));

        if (! $ok) {
            throw new \DomainException('Perubahan status tidak diizinkan dari status saat ini.');
        }

        $order = $order->fresh();

        if ($old !== $newStatus) {
            $this->notifications->orderStatusChanged($order, $old);
        }

        if ($newStatus === Order::COMPLETED) {
            try {
                $this->settlements->createFromOrder($order);
            } catch (\Throwable $e) {
                Log::warning('Setoran gagal dibuat: ' . $e->getMessage());
            }
        }

        return true;
    }

    /**
     * Pembeli membatalkan pesanan (sebelum diproses).
     */
    public function cancelByBuyer(Order $order, string $reason = ''): bool
    {
        if (! $order->canBuyerCancel()) {
            throw new \DomainException('Pesanan tidak bisa dibatalkan pada status ini.');
        }

        $ok = DB::transaction(function () use ($order, $reason): bool {
            foreach ($order->items as $item) {
                if ($item->resellerProduct) {
                    $this->stock->restoreBakulStock($item->resellerProduct, $item->quantity, $order->id);
                }
            }

            $order->update(['cancel_reason' => $reason]);

            return $order->transitionTo(Order::CANCELLED, 'Dibatalkan pembeli: ' . $reason, 'pembeli', $order->user_id);
        });

        if ($ok) {
            $this->notifications->orderStatusChanged($order->fresh(), Order::PENDING_PAYMENT);
        }

        return $ok;
    }

    public function calculatePlatformFee(float $transactionBase): float
    {
        $min       = (float) config('zyura.platform_fee.min', 500);
        $max       = (float) config('zyura.platform_fee.max', 5000);
        $threshold = max((float) config('zyura.platform_fee.threshold', 500000), 1);

        $ratio = min(max($transactionBase, 0) / $threshold, 1.0);

        return round($min + ($max - $min) * $ratio);
    }
}
