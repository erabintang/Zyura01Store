{{--
 | Panduan mode sandbox iPaymu.
 |
 | Pada mode sandbox iPaymu hanya menampilkan contoh QRIS/VA (tidak bisa
 | dibayar sungguhan), sehingga pembayaran harus diselesaikan lewat simulator
 | callback iPaymu. Blok ini hanya tampil saat kredensial sandbox terpasang.
--}}
@php
    $sandboxAktif = config('ipaymu.is_sandbox') && filled(config('ipaymu.va')) && filled(config('ipaymu.api_key'));
    $sandboxHost = request()->getHost();
    $sandboxNotifyPublik = ! in_array($sandboxHost, ['127.0.0.1', 'localhost', '::1'], true);
@endphp

@if ($sandboxAktif)
    <div class="mb-3 p-3" style="background:#fff9e8;border:1px dashed #e0b64c;border-radius:10px;">
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="fa-solid fa-flask" style="color:#b8860b"></i>
            <strong style="font-size:13px;">Mode Sandbox iPaymu — cara menyelesaikan pembayaran uji</strong>
        </div>

        <p class="text-muted-sm mb-2">
            Pada mode sandbox, QRIS dan nomor Virtual Account di halaman iPaymu
            <strong>tidak bisa dibayar sungguhan</strong> — scan pakai DANA/GoPay/Gojek akan ditolak
            (contoh: <em>"Kode ini belum terdaftar" / QR2603XXS</em>). Ini perilaku sandbox iPaymu,
            bukan kerusakan aplikasi. Pembayaran diselesaikan lewat simulator milik iPaymu.
        </p>

        <ol class="ps-3 mb-2" style="font-size:12px;color:#4a5663;line-height:1.8;">
            <li>Klik <strong>Bayar Sekarang</strong>, lalu pilih kanal (mis. QRIS) di halaman iPaymu — langkah ini membuat transaksi uji.
                <strong>Jangan scan QR-nya</strong>, pakai tautan simulasi di halaman itu.</li>
            <li>Pada halaman bayar sandbox, klik tautan simulasi pembayaran
                (<em>"Click Here to simulate payment" / "Klik Disini"</em>), atau buka
                <a href="https://sandbox.ipaymu.com/send-notify" target="_blank" rel="noopener">simulator callback iPaymu</a>.
                Menu <strong>Tes Notify</strong> di dashboard sandbox juga bisa dipakai.</li>
            <li>Pilih Flag <strong>Merchant Ref ID</strong>, tempel kode di bawah, status <strong>Success</strong>, lalu <strong>SUBMIT</strong>.</li>
            <li>iPaymu mengirim notifikasi ke aplikasi ini dan status pesanan berubah otomatis menjadi
                <strong>Menunggu konfirmasi</strong>.</li>
        </ol>

        <div style="font-size:12px;">
            <div>Merchant Ref ID: <code>{{ $order->order_number }}</code></div>
            @if ($order->ipaymu_session_id)
                <div>Session ID: <code>{{ $order->ipaymu_session_id }}</code></div>
            @endif
            @if ($order->ipaymu_transaction_id)
                <div>iPaymu Trx ID: <code>{{ $order->ipaymu_transaction_id }}</code></div>
            @endif
        </div>

        @unless ($sandboxNotifyPublik)
            <div class="mt-2" style="font-size:12px;color:#a94442;">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                Anda membuka aplikasi melalui <strong>{{ $sandboxHost }}</strong>, sehingga server iPaymu tidak dapat
                mengirim notifikasi ke <code>{{ route('ipaymu.notify') }}</code>. Jalankan tunnel
                (<code>ngrok http 8001 --url https://&lt;domain&gt;.ngrok-free.dev</code>) lalu buka aplikasi lewat URL
                publik tersebut agar langkah 4 berjalan.
            </div>
        @endunless
    </div>
@endif
