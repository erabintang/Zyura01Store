<footer class="footer">
    <div class="wrap">
        <div class="footer__grid">
            <div>
                <a href="{{ route('home') }}" class="brand">
                    @include('partials.brand-mark', ['size' => 36])
                    <span class="brand__text" style="color:#fff;">ZYURA<span>01</span> STORE</span>
                </a>
                <p class="small" style="margin-top:12px;max-width:34ch;color:#D9BFA3;">
                    Platform pemasaran & pemesanan produk UMKM makanan Kabupaten Brebes dengan model kemitraan Bakul Ingser.
                </p>
            </div>

            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="{{ route('catalog.index') }}">Katalog produk</a></li>
                    <li><a href="{{ route('catalog.index', ['tersedia' => 1]) }}">Stok siap kirim</a></li>
                    <li><a href="{{ route('cart.index') }}">Keranjang</a></li>
                    <li><a href="{{ auth()->check() ? route('buyer.orders.index') : route('login') }}">Status pesanan</a></li>
                </ul>
            </div>

            <div>
                <h4>Kemitraan</h4>
                <ul>
                    <li><a href="{{ route('pages.join-bakul') }}">Gabung Bakul Ingser</a></li>
                    <li><a href="{{ route('pages.how') }}">Alur kemitraan</a></li>
                    <li><a href="{{ route('register') }}">Daftar akun</a></li>
                    <li><a href="{{ route('login') }}">Masuk panel</a></li>
                </ul>
            </div>

            <div>
                <h4>Bantuan</h4>
                <ul>
                    <li><a href="{{ route('pages.terms') }}">Syarat & ketentuan</a></li>
                    <li><a href="{{ route('pages.about') }}">Tentang kami</a></li>
                    <li><a href="https://wa.me/6288237166905" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Customer service: 0882-3716-6905</a></li>
                    <li>Brebes, Jawa Tengah</li>
                </ul>
            </div>
        </div>

        <div class="footer__bottom">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. Dibangun dengan Laravel 12 · Blade · CSS vanilla.</span>
            <span>Transfer bank · QRIS · E-Wallet Virtual Account</span>
        </div>
    </div>
</footer>
