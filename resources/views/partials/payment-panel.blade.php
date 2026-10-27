{{--
 | Panel pembayaran bersama untuk halaman sukses checkout dan detail pesanan.
 |
 | Gateway dipilih otomatis lewat config/payment.php:
 |   Midtrans  -> QRIS, GoPay, ShopeePay, VA, gerai retail, kartu
 |   iPaymu    -> hosted checkout (sandbox hanya contoh QRIS)
 |   manual    -> virtual account simulasi bawaan aplikasi
 |
 | Tombol simulasi hanya tampil saat PAYMENT_DEMO_MODE aktif (local/testing).
--}}
@inject('gateway', 'App\Services\PaymentGateway')

@php
    $pending = $order->status === \App\Models\Order::PENDING_PAYMENT;
    $active = $gateway->active();
    $demo = $gateway->demo();
    $sandbox = $gateway->isSandbox();
@endphp

@if (! $pending)
    <div class="alert alert-success mb-0">
        <i class="fa-solid fa-circle-check me-1"></i>
        Pembayaran sudah diterima. Pesanan menunggu konfirmasi penjual.
    </div>
@else
    @if ($active === 'midtrans')
        <div class="mb-3 p-3" style="background:#f4f7fb;border:1px solid var(--line);border-radius:10px;">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div>
                    <div class="text-muted-sm">Pembayaran aman via Midtrans</div>
                    <strong style="font-size:14px;">Total tagihan {{ rupiah($order->total) }}</strong>
                </div>
                <a href="{{ route('checkout.payment', $order) }}" class="btn btn-brand btn-sm">
                    <i class="fa-solid fa-lock me-1"></i> Bayar Sekarang
                </a>
            </div>
            <div class="text-muted-sm mt-2 mb-0">
                Satu halaman bayar untuk <strong>QRIS, GoPay, ShopeePay, Virtual Account, gerai retail, dan kartu</strong>.
                Status pesanan diperbarui otomatis setelah pembayaran diterima.
            </div>
        </div>

        @if ($sandbox)
            <div class="mb-3 p-3" style="background:#fff9e8;border:1px dashed #e0b64c;border-radius:10px;">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="fa-solid fa-flask" style="color:#b8860b"></i>
                    <strong style="font-size:13px;">Mode Sandbox Midtrans — pembayaran bisa diselesaikan</strong>
                </div>
                <p class="text-muted-sm mb-2">
                    Berbeda dari sandbox iPaymu, transaksi sandbox Midtrans <strong>benar-benar dapat
                    dituntaskan</strong> memakai simulator resmi mereka, tanpa memotong uang sungguhan:
                </p>
                <ol class="ps-3 mb-2" style="font-size:12px;color:#4a5663;line-height:1.8;">
                    <li>Klik <strong>Bayar Sekarang</strong>, lalu pilih kanal (QRIS, GoPay, ShopeePay, atau VA).</li>
                    <li>Untuk <strong>GoPay</strong>: klik tautan <em>GoPay Simulator</em> yang muncul di halaman bayar, lalu setujui pembayaran.</li>
                    <li>Untuk <strong>QRIS</strong>: buka simulator QRIS Midtrans dan setujui transaksi berstatus <em>pending</em>.</li>
                    <li>Untuk <strong>Virtual Account</strong>: buka simulator VA sesuai bank, lalu tekan <em>Pay</em>.</li>
                    <li>Setelah selesai, Anda kembali ke aplikasi dan status pesanan berubah menjadi
                        <strong>Menunggu konfirmasi</strong>.</li>
                </ol>
                @if ($order->midtrans_order_id)
                    <div style="font-size:12px;">ID transaksi Midtrans: <code>{{ $order->midtrans_order_id }}</code></div>
                @endif
            </div>
        @endif
    @elseif ($active === 'ipaymu')
        <div class="mb-3 p-3" style="background:#f4f7fb;border:1px solid var(--line);border-radius:10px;">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div>
                    <div class="text-muted-sm">Pembayaran aman via iPaymu</div>
                    <strong style="font-size:14px;">Total tagihan {{ rupiah($order->total) }}</strong>
                </div>
                <a href="{{ route('checkout.payment', $order) }}" class="btn btn-brand btn-sm">
                    <i class="fa-solid fa-lock me-1"></i> Bayar Sekarang
                </a>
            </div>
            <div class="text-muted-sm mt-2 mb-0">
                Dialihkan ke halaman hosted iPaymu. Status pesanan diperbarui otomatis setelah pembayaran diterima.
            </div>
        </div>

        @include('partials.ipaymu-sandbox-help', ['order' => $order])
    @else
        <div class="va-box mb-3">
            <div>
                <div class="text-muted-sm">Nomor Virtual Account {{ $order->payment_method }}</div>
                <div class="va-num" id="va-number">{{ $order->va_number }}</div>
                <div class="text-muted-sm">a.n. SMEXPO — {{ $order->store?->name }}</div>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $order->va_number }}">
                <i class="fa-regular fa-copy me-1"></i> Salin
            </button>
        </div>

        <div class="summary-line">
            <span>Subtotal produk</span><strong>{{ rupiah($order->subtotal) }}</strong>
        </div>
        <div class="summary-line">
            <span>Ongkos kirim ({{ $order->courier }} {{ $order->courier_service }})</span>
            <strong>{{ rupiah($order->shipping_cost) }}</strong>
        </div>
        <div class="summary-total">
            <span>Total yang harus dibayar</span>
            <span>{{ rupiah($order->total) }}</span>
        </div>

        <div class="divider"></div>
        <ol class="ps-3 mb-0" style="font-size:12px;color:#4a5663;line-height:1.9;">
            <li>Buka aplikasi mobile banking atau ATM bank {{ $order->payment_method }}.</li>
            <li>Pilih menu <strong>Bayar / Virtual Account</strong>.</li>
            <li>Masukkan nomor Virtual Account di atas.</li>
            <li>Pastikan nominal sesuai, lalu selesaikan pembayaran.</li>
            <li>Kembali ke halaman pesanan dan tekan <strong>"Simulasikan pembayaran"</strong> (mode demo).</li>
        </ol>
    @endif

    @if ($demo)
        <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <strong style="font-size:12.5px;"><i class="fa-solid fa-flask me-1" style="color:#b8860b"></i> Mode demo aktif</strong>
                <div class="text-muted-sm">Tandai pesanan lunas tanpa pembayaran sungguhan — khusus pengujian alur.</div>
            </div>
            <form method="POST" action="{{ route('account.orders.pay', $order) }}">
                @csrf
                <button class="btn btn-outline-navy btn-sm" type="submit">
                    Simulasikan pembayaran
                </button>
            </form>
        </div>
    @endif
@endif
