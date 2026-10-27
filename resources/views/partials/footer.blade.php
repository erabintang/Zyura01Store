<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand">
                    <img src="{{ asset('assets/img/smexpo-logo.png') }}" alt="SMEXPO" class="brand-mark" style="width:34px;height:34px;">
                    <span class="brand-text">
                        <span class="brand-name">SMEXPO<span>.</span></span>
                        <span class="brand-sub">UMKM Binaan Pertamina</span>
                    </span>
                </div>
                <p class="footer-about">
                    SMEXPO adalah marketplace resmi produk UMKM binaan Pertamina. Kami menghubungkan
                    perajin dan pelaku usaha lokal dengan pembeli di seluruh Indonesia.
                </p>
                <div class="socials mt-3">
                    <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                    <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="footer-title">Belanja</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('products.index') }}">Semua Produk</a></li>
                    <li><a href="{{ route('products.index', ['hampers' => 1]) }}">Hampers Lebaran</a></li>
                    <li><a href="{{ route('products.index', ['sort' => 'popular']) }}">Paling Laris</a></li>
                    <li><a href="{{ route('products.index', ['sort' => 'newest']) }}">Produk Terbaru</a></li>
                    <li><a href="{{ route('stores.index') }}">Rekomendasi Toko</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="footer-title">Kategori</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('products.index', ['category' => 'fashion']) }}">Fashion</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'food-beverages']) }}">Food &amp; Beverages</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'craft']) }}">Craft</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'homedecor']) }}">Homedecor</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'body-health-care']) }}">Body &amp; Health Care</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'souvenir']) }}">Souvenir</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-12">
                <h6 class="footer-title">Bantuan &amp; Informasi</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('pages.about') }}">Tentang SMEXPO</a></li>
                    <li><a href="{{ route('pages.help') }}">Pusat Bantuan</a></li>
                    <li><a href="{{ route('pages.terms') }}">Syarat &amp; Ketentuan</a></li>
                    <li><a href="{{ route('seller.create') }}">Daftar Toko Gratis</a></li>
                </ul>
                <h6 class="footer-title mt-3">Metode Pembayaran</h6>
                <div class="footer-pay">
                    <span>BRIVA</span><span>BNI</span><span>Mandiri</span><span>PermataBank</span><span>GoPay</span>
                </div>
                <h6 class="footer-title mt-3">Pengiriman</h6>
                <div class="footer-pay">
                    <span>Gojek</span><span>GrabExpress</span><span>Deliveree</span><span>JNE</span>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} SMEXPO — PT Pertamina (Persero). Seluruh hak cipta dilindungi.</span>
            <span>Marketplace UMKM Binaan Pertamina · Dibangun dengan Laravel {{ Illuminate\Foundation\Application::VERSION }}</span>
        </div>
    </div>
</footer>
