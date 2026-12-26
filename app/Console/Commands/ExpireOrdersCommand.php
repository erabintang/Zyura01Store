<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;

/**
 * Membatalkan pesanan yang masih menunggu pembayaran (pending_payment)
 * setelah batas 24 jam lewat. Stok Bakul dikembalikan satu kali lewat
 * OrderService::advance(). Pesanan yang sudah mengirim bukti
 * (waiting_confirmation) tidak disentuh.
 */
class ExpireOrdersCommand extends Command
{
    protected $signature = 'zyura:expire-orders';

    protected $description = 'Batalkan pesanan pending_payment yang pembayarannya kedaluwarsa dan kembalikan stoknya.';

    public function handle(OrderService $orders): int
    {
        $now      = now();
        $fallback = $now->copy()->subHours(24);
        $expired  = 0;

        $query = Order::query()
            ->where('status', Order::PENDING_PAYMENT)
            ->where(function ($q) use ($now, $fallback): void {
                $q->whereHas('payment', function ($p) use ($now, $fallback): void {
                    $p->where(function ($inner) use ($now, $fallback): void {
                        $inner->where('expires_at', '<=', $now)
                            ->orWhere(function ($noExpiry) use ($fallback): void {
                                $noExpiry->whereNull('expires_at')->where('created_at', '<=', $fallback);
                            });
                    });
                })->orWhere(function ($noPayment) use ($fallback): void {
                    $noPayment->whereDoesntHave('payment')->where('created_at', '<=', $fallback);
                });
            });

        $query->orderBy('id')->chunkById(50, function ($ordersChunk) use ($orders, &$expired): void {
            foreach ($ordersChunk as $order) {
                try {
                    $orders->advance(
                        $order,
                        Order::CANCELLED,
                        'Pembayaran kedaluwarsa (lebih dari 24 jam). Stok dikembalikan otomatis.',
                        null
                    );

                    $order->payment?->update(['status' => 'expired']);
                    $expired++;
                } catch (\DomainException $e) {
                    $this->warn("Pesanan {$order->order_number} dilewati: {$e->getMessage()}");
                }
            }
        });

        $this->info("Pesanan kedaluwarsa dibatalkan: {$expired}");

        return self::SUCCESS;
    }
}
