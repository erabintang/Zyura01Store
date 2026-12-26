<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\BakulRegisterController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MitraRegisterController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RoleController;
use App\Http\Controllers\Bakul;
use App\Http\Controllers\Buyer;
use App\Http\Controllers\ChunkUploadController;
use App\Http\Controllers\Mitra;
use App\Http\Controllers\PublicSite;
use App\Http\Controllers\StorageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ZYURA01 Store — Route Web
|--------------------------------------------------------------------------
| Laravel 12 · Full Blade · CSS vanilla · tanpa Vite
| Empat peran: super_admin, mitra, bakul, pembeli
| Semua halaman detail memakai slug / nomor unik.
*/

// ---------------------------------------------------------------
// Berkas storage (fallback untuk FS tanpa symlink/junction, mis. FAT32)
// ---------------------------------------------------------------
Route::get('/storage/{path}', [StorageController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.serve');

// Bukti bayar/restock/setoran: hanya untuk pihak berhak (lihat ProofController).
Route::get('/bukti/{path}', [\App\Http\Controllers\ProofController::class, 'show'])
    ->where('path', '.*')
    ->name('proof.show');

// ---------------------------------------------------------------
// Publik
// ---------------------------------------------------------------
Route::controller(PublicSite\BerandaController::class)->group(function (): void {
    Route::get('/', 'index')->name('home');
});

Route::controller(PublicSite\KatalogController::class)->group(function (): void {
    Route::get('/produk', 'index')->name('catalog.index');
    Route::get('/produk/{product:slug}', 'show')->name('catalog.show');
    Route::get('/kategori/{category:slug}', 'category')->name('catalog.category');
});

Route::controller(PublicSite\TokoController::class)->group(function (): void {
    // Prefix /umkm dipakai agar tidak bentrok dengan panel /mitra/…
    Route::get('/umkm/{umkm:slug}', 'mitra')->name('storefront.mitra');
    Route::get('/toko/{bakul:slug}', 'bakul')->name('storefront.bakul');
    Route::post('/umkm/{umkm:slug}/ajukan-bakul', 'applyBakul')->middleware('auth')->name('storefront.apply-bakul');
});

// Reels promosi Bakul (video pendek ala media sosial) + streaming video.
Route::get('/reels', [PublicSite\ReelController::class, 'index'])->name('reels.index');
Route::get('/reels/{reel}/video', [PublicSite\ReelController::class, 'video'])->name('reels.video');

Route::controller(PublicSite\HalamanController::class)->group(function (): void {
    Route::get('/tentang', 'about')->name('pages.about');
    Route::get('/cara-kerja', 'howItWorks')->name('pages.how');
    Route::get('/syarat-ketentuan', 'terms')->name('pages.terms');
    Route::get('/gabung-bakul', 'joinBakul')->name('pages.join-bakul');
});

Route::get('/keranjang', [PublicSite\KeranjangController::class, 'index'])->name('cart.index');
Route::post('/keranjang/{resellerProduct}', [PublicSite\KeranjangController::class, 'store'])->middleware('auth')->name('cart.store');
Route::patch('/keranjang/item/{cartItem}', [PublicSite\KeranjangController::class, 'update'])->middleware('auth')->name('cart.update');
Route::delete('/keranjang/item/{cartItem}', [PublicSite\KeranjangController::class, 'destroy'])->middleware('auth')->name('cart.destroy');

// ---------------------------------------------------------------
// Autentikasi
// ---------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store']);

    // Login khusus Admin Web: halaman terpisah, tanpa tombol Google.
    Route::get('/admin/masuk', [AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/masuk', [AdminLoginController::class, 'store']);
    // Pendaftaran dipisah per peran: Pembeli, Mitra UMKM, dan Bakul Ingser.
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store']);

    Route::get('/mitra/daftar', [MitraRegisterController::class, 'create'])->name('mitra.register');
    Route::post('/mitra/daftar', [MitraRegisterController::class, 'store']);

    Route::get('/gabung-bakul/daftar', [BakulRegisterController::class, 'create'])->name('bakul.register');
    Route::post('/gabung-bakul/daftar', [BakulRegisterController::class, 'store']);

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Unggah berkas berpotongan (chunk) agar unggahan gambar/video tetap ringan.
Route::middleware('auth')->prefix('unggah')->name('upload.')->group(function (): void {
    Route::post('/potongan', [ChunkUploadController::class, 'chunk'])->name('chunk');
    Route::post('/gabung', [ChunkUploadController::class, 'complete'])->name('complete');
});

// Asisten AI (chat + text-to-speech) — bisa dipakai semua pengunjung, dibatasi lajunya.
Route::middleware('throttle:30,1')->prefix('api/ai')->name('ai.')->group(function (): void {
    Route::post('/chat', [\App\Http\Controllers\Api\AiController::class, 'chat'])->name('chat');
    Route::post('/tts', [\App\Http\Controllers\Api\AiController::class, 'tts'])->name('tts');
});

// Ubah password untuk Mitra & Bakul (Pembeli memakai /akun/profil/password).
Route::put('/profil-akun/password', [AkunController::class, 'updatePassword'])
    ->middleware('auth')
    ->name('account.password');

// Akun Bakul yang juga Pembeli memilih mode masuk setelah login.
Route::middleware('auth')->group(function (): void {
    Route::get('/pilih-peran', [RoleController::class, 'show'])->name('role.choose');
    Route::post('/pilih-peran', [RoleController::class, 'store'])->name('role.choose.store');
});

// Pembeli yang sudah punya akun mengajukan jadi Bakul dari halaman Gabung Bakul.
Route::post('/gabung-bakul/ajukan', [PublicSite\HalamanController::class, 'applyBakul'])
    ->middleware('auth')
    ->name('pages.join-bakul.apply');

// Halaman tunggu verifikasi akun (di luar grup verified_account agar tidak looping)
Route::get('/menunggu-verifikasi', [Buyer\DasborController::class, 'pending'])
    ->middleware('auth')
    ->name('account.pending');

// ---------------------------------------------------------------
// Checkout & pembayaran (thank-you page publik via signed link email)
// ---------------------------------------------------------------
Route::controller(PublicSite\CheckoutController::class)->group(function (): void {
    Route::get('/checkout', 'index')->middleware(['auth', 'profile.complete'])->name('checkout.index');
    Route::post('/checkout', 'store')->middleware(['auth', 'profile.complete'])->name('checkout.store');
});

Route::controller(PublicSite\PembayaranController::class)->group(function (): void {
    Route::get('/pesanan/{order:order_number}/bayar', 'thankYou')->name('payment.thank-you');
    Route::post('/pesanan/{order:order_number}/bayar', 'submit')->middleware(['auth', 'profile.complete'])->name('payment.submit');
    Route::get('/pesanan/{order:order_number}/status', 'status')->name('payment.status');
});

// ---------------------------------------------------------------
// Pembeli
// ---------------------------------------------------------------
Route::middleware(['auth', 'verified_account'])->prefix('akun')->name('buyer.')->group(function (): void {
    Route::get('/', [Buyer\DasborController::class, 'index'])->name('dashboard');

    Route::get('/profil', [Buyer\ProfilController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [Buyer\ProfilController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [Buyer\ProfilController::class, 'updatePassword'])->name('profile.password');

    Route::get('/alamat', [Buyer\AlamatController::class, 'index'])->name('addresses.index');
    Route::post('/alamat', [Buyer\AlamatController::class, 'store'])->name('addresses.store');
    Route::put('/alamat/{address}', [Buyer\AlamatController::class, 'update'])->name('addresses.update');
    Route::delete('/alamat/{address}', [Buyer\AlamatController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/alamat/{address}/utama', [Buyer\AlamatController::class, 'setPrimary'])->name('addresses.primary');

    Route::get('/wishlist', [Buyer\WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product:slug}', [Buyer\WishlistController::class, 'toggle'])->name('wishlist.toggle');

    Route::get('/pesanan', [Buyer\PesananController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [Buyer\PesananController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:order_number}/batal', [Buyer\PesananController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order:order_number}/selesai', [Buyer\PesananController::class, 'complete'])->name('orders.complete');
    Route::post('/pesanan/{order:order_number}/ulasan', [Buyer\PesananController::class, 'review'])->name('orders.review');

    Route::get('/notifikasi', [Buyer\NotifikasiController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{notification}/baca', [Buyer\NotifikasiController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [Buyer\NotifikasiController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifikasi/jumlah', [Buyer\NotifikasiController::class, 'count'])->name('notifications.count');
});

// ---------------------------------------------------------------
// Mitra UMKM
// ---------------------------------------------------------------
Route::middleware(['auth', 'mitra', 'verified_account'])->prefix('mitra')->name('mitra.')->group(function (): void {
    Route::get('/', [Mitra\DasborController::class, 'index'])->name('dashboard');

    Route::get('/produk', [Mitra\ProdukController::class, 'index'])->name('products.index');
    Route::get('/produk/baru', [Mitra\ProdukController::class, 'create'])->middleware('profile.complete')->name('products.create');
    Route::post('/produk', [Mitra\ProdukController::class, 'store'])->middleware('profile.complete')->name('products.store');
    Route::get('/produk/{product:slug}/edit', [Mitra\ProdukController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product:slug}', [Mitra\ProdukController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product:slug}', [Mitra\ProdukController::class, 'destroy'])->name('products.destroy');
    Route::patch('/produk/{product:slug}/status', [Mitra\ProdukController::class, 'toggle'])->name('products.toggle');
    Route::delete('/produk/{product:slug}/gambar/{image}', [Mitra\ProdukController::class, 'destroyImage'])->name('products.images.destroy');

    Route::post('/produk/{product:slug}/opsi-harga', [Mitra\OpsiHargaController::class, 'store'])->name('price-options.store');
    Route::put('/opsi-harga/{priceOption}', [Mitra\OpsiHargaController::class, 'update'])->name('price-options.update');
    Route::delete('/opsi-harga/{priceOption}', [Mitra\OpsiHargaController::class, 'destroy'])->name('price-options.destroy');

    Route::get('/kemitraan', [Mitra\KemitraanController::class, 'index'])->name('partnerships.index');
    Route::get('/kemitraan/{partnership}', [Mitra\KemitraanController::class, 'show'])->name('partnerships.show');
    Route::post('/kemitraan/{partnership}/setujui', [Mitra\KemitraanController::class, 'approve'])->name('partnerships.approve');
    Route::post('/kemitraan/{partnership}/tolak', [Mitra\KemitraanController::class, 'reject'])->name('partnerships.reject');
    Route::post('/kemitraan/undang', [Mitra\KemitraanController::class, 'invite'])->name('partnerships.invite');
    Route::post('/kemitraan/{partnership}/keluarkan', [Mitra\KemitraanController::class, 'terminate'])->name('partnerships.terminate');

    Route::get('/restock', [Mitra\RestockController::class, 'index'])->name('restock.index');
    Route::post('/restock/{restockRequest}/setujui', [Mitra\RestockController::class, 'approve'])->name('restock.approve');
    Route::post('/restock/{restockRequest}/tolak', [Mitra\RestockController::class, 'reject'])->name('restock.reject');
    Route::post('/restock/{restockRequest}/verifikasi/{payment}', [Mitra\RestockController::class, 'verifyPayment'])->name('restock.payments.verify');
    Route::post('/restock/{restockRequest}/tolak-bayar/{payment}', [Mitra\RestockController::class, 'rejectPayment'])->name('restock.payments.reject');

    Route::get('/retur', [Mitra\ReturController::class, 'index'])->name('returns.index');
    Route::post('/retur/{stockReturn}/setujui', [Mitra\ReturController::class, 'approve'])->name('returns.approve');
    Route::post('/retur/{stockReturn}/tolak', [Mitra\ReturController::class, 'reject'])->name('returns.reject');

    Route::get('/distribusi', [Mitra\DistribusiController::class, 'index'])->name('distributions.index');
    Route::get('/distribusi/baru', [Mitra\DistribusiController::class, 'create'])->name('distributions.create');
    Route::post('/distribusi', [Mitra\DistribusiController::class, 'store'])->middleware('profile.complete')->name('distributions.store');
    Route::get('/distribusi/opsi-harga/{product:id}', [Mitra\DistribusiController::class, 'priceOptions'])->name('distributions.price-options');

    Route::get('/pesanan', [Mitra\PesananController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [Mitra\PesananController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:order_number}/status', [Mitra\PesananController::class, 'advance'])->name('orders.advance');

    Route::get('/setoran', [Mitra\SetoranController::class, 'index'])->name('settlements.index');
    Route::get('/setoran/{settlement}', [Mitra\SetoranController::class, 'show'])->name('settlements.show');
    Route::post('/setoran/{settlement}/verifikasi/{payment}', [Mitra\SetoranController::class, 'verifyPayment'])->name('settlements.verify');

    Route::get('/toko', [Mitra\TokoProfilController::class, 'edit'])->name('shop.edit');
    Route::put('/toko', [Mitra\TokoProfilController::class, 'update'])->name('shop.update');
    Route::post('/toko/qris', [Mitra\TokoProfilController::class, 'updateQris'])->name('shop.qris');
    Route::post('/toko/rekening', [Mitra\TokoProfilController::class, 'storeBank'])->name('banks.store');
    Route::delete('/toko/rekening/{bankAccount}', [Mitra\TokoProfilController::class, 'destroyBank'])->name('banks.destroy');
});

// ---------------------------------------------------------------
// Bakul Ingser
// ---------------------------------------------------------------
Route::middleware(['auth', 'bakul', 'verified_account'])->prefix('bakul')->name('bakul.')->group(function (): void {
    Route::get('/', [Bakul\DasborController::class, 'index'])->name('dashboard');

    Route::get('/kemitraan', [Bakul\KemitraanController::class, 'index'])->name('partnerships.index');
    Route::get('/kemitraan/daftar', [Bakul\KemitraanController::class, 'create'])->middleware('profile.complete')->name('partnerships.create');
    Route::post('/kemitraan', [Bakul\KemitraanController::class, 'store'])->middleware('profile.complete')->name('partnerships.store');
    Route::get('/kemitraan/{partnership}', [Bakul\KemitraanController::class, 'show'])->name('partnerships.show');
    Route::get('/kemitraan/{partnership}/perjanjian', [Bakul\KemitraanController::class, 'agreement'])->name('partnerships.agreement');
    Route::post('/kemitraan/{partnership}/tanda-tangan', [Bakul\KemitraanController::class, 'signAgreement'])->name('partnerships.sign');

    Route::get('/restock', [Bakul\RestockController::class, 'index'])->name('restock.index');
    Route::get('/restock/baru', [Bakul\RestockController::class, 'create'])->middleware('profile.complete')->name('restock.create');
    Route::post('/restock', [Bakul\RestockController::class, 'store'])->middleware('profile.complete')->name('restock.store');
    Route::post('/restock/{restockRequest}/batal', [Bakul\RestockController::class, 'cancel'])->name('restock.cancel');

    // Reels promosi toko (khusus Bakul): deskripsi + tandai beberapa produk sendiri.
    Route::get('/reels', [Bakul\ReelsController::class, 'index'])->name('reels.index');
    Route::get('/reels/baru', [Bakul\ReelsController::class, 'create'])->name('reels.create');
    Route::post('/reels', [Bakul\ReelsController::class, 'store'])->name('reels.store');
    Route::patch('/reels/{reel}/tampil', [Bakul\ReelsController::class, 'toggle'])->name('reels.toggle');
    Route::delete('/reels/{reel}', [Bakul\ReelsController::class, 'destroy'])->name('reels.destroy');

    Route::get('/etalase', [Bakul\EtalaseController::class, 'index'])->name('etalase.index');
    Route::post('/etalase/{resellerProduct}/tampil', [Bakul\EtalaseController::class, 'toggle'])->middleware('profile.complete')->name('etalase.toggle');
    Route::put('/etalase/{resellerProduct}/harga', [Bakul\EtalaseController::class, 'updatePrice'])->middleware('profile.complete')->name('etalase.price');
    Route::get('/etalase/{resellerProduct}/status-wa', [Bakul\EtalaseController::class, 'waStatus'])->middleware('profile.complete')->name('etalase.wa');

    Route::get('/pesanan', [Bakul\PesananController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [Bakul\PesananController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:order_number}/status', [Bakul\PesananController::class, 'advance'])->name('orders.advance');

    Route::get('/konfirmasi-bayar', [Bakul\KonfirmasiBayarController::class, 'index'])->name('payments.index');
    Route::post('/konfirmasi-bayar/{confirmation}/verifikasi', [Bakul\KonfirmasiBayarController::class, 'verify'])->name('payments.verify');
    Route::post('/konfirmasi-bayar/{confirmation}/tolak', [Bakul\KonfirmasiBayarController::class, 'reject'])->name('payments.reject');

    Route::get('/setoran', [Bakul\SetoranController::class, 'index'])->name('settlements.index');
    Route::get('/setoran/{settlement}', [Bakul\SetoranController::class, 'show'])->name('settlements.show');
    Route::post('/setoran/{settlement}/bayar', [Bakul\SetoranController::class, 'pay'])->name('settlements.pay');

    Route::get('/penjualan-luar', [Bakul\PenjualanLuarController::class, 'index'])->name('offline-sales.index');
    Route::post('/penjualan-luar', [Bakul\PenjualanLuarController::class, 'store'])->name('offline-sales.store');

    Route::get('/retur', [Bakul\ReturController::class, 'index'])->name('returns.index');
    Route::post('/retur', [Bakul\ReturController::class, 'store'])->name('returns.store');

    Route::get('/toko', [Bakul\TokoProfilController::class, 'edit'])->name('shop.edit');
    Route::put('/toko', [Bakul\TokoProfilController::class, 'update'])->name('shop.update');
    Route::post('/toko/qris', [Bakul\TokoProfilController::class, 'updateQris'])->name('shop.qris');
    Route::post('/toko/rekening', [Bakul\TokoProfilController::class, 'storeBank'])->name('banks.store');
    Route::delete('/toko/rekening/{bankAccount}', [Bakul\TokoProfilController::class, 'destroyBank'])->name('banks.destroy');
});

// ---------------------------------------------------------------
// Super Admin
// ---------------------------------------------------------------
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [Admin\DasborController::class, 'index'])->name('dashboard');

    Route::get('/pengguna', [Admin\PenggunaController::class, 'index'])->name('users.index');
    Route::get('/pengguna/baru', [Admin\PenggunaController::class, 'create'])->name('users.create');
    Route::post('/pengguna', [Admin\PenggunaController::class, 'store'])->name('users.store');
    Route::get('/pengguna/{user}/edit', [Admin\PenggunaController::class, 'edit'])->name('users.edit');
    Route::put('/pengguna/{user}', [Admin\PenggunaController::class, 'update'])->name('users.update');
    Route::patch('/pengguna/{user}/status', [Admin\PenggunaController::class, 'updateStatus'])->name('users.status');
    Route::delete('/pengguna/{user}', [Admin\PenggunaController::class, 'destroy'])->name('users.destroy');

    Route::get('/mitra', [Admin\MitraController::class, 'index'])->name('mitra.index');
    Route::post('/mitra', [Admin\MitraController::class, 'store'])->name('mitra.store');
    Route::patch('/mitra/{umkm}/status', [Admin\MitraController::class, 'updateStatus'])->name('mitra.status');

    Route::get('/bakul', [Admin\BakulController::class, 'index'])->name('bakul.index');
    Route::patch('/bakul/{user}/status', [Admin\BakulController::class, 'updateStatus'])->name('bakul.status');
    Route::post('/bakul/hubungkan', [Admin\BakulController::class, 'attach'])->name('bakul.attach');

    Route::get('/restock', [Admin\RestockController::class, 'index'])->name('restock.index');

    Route::get('/kategori', [Admin\KategoriController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [Admin\KategoriController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category:slug}', [Admin\KategoriController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category:slug}', [Admin\KategoriController::class, 'destroy'])->name('categories.destroy');

    Route::get('/wilayah', [Admin\WilayahController::class, 'index'])->name('regions.index');
    Route::post('/wilayah', [Admin\WilayahController::class, 'store'])->name('regions.store');
    Route::delete('/wilayah/{region}', [Admin\WilayahController::class, 'destroy'])->name('regions.destroy');

    Route::get('/produk', [Admin\ProdukController::class, 'index'])->name('products.index');
    Route::patch('/produk/{product:slug}/status', [Admin\ProdukController::class, 'toggle'])->name('products.toggle');

    Route::get('/pesanan', [Admin\PesananController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [Admin\PesananController::class, 'show'])->name('orders.show');

    Route::get('/konfirmasi-bayar', [Admin\KonfirmasiBayarController::class, 'index'])->name('payments.index');
    Route::get('/konfirmasi-bayar/{confirmation}/berkas', [Admin\KonfirmasiBayarController::class, 'file'])->name('payments.file');
    Route::post('/konfirmasi-bayar/{confirmation}/verifikasi', [Admin\KonfirmasiBayarController::class, 'verify'])->name('payments.verify');
    Route::post('/konfirmasi-bayar/{confirmation}/tolak', [Admin\KonfirmasiBayarController::class, 'reject'])->name('payments.reject');

    Route::get('/setoran', [Admin\SetoranController::class, 'index'])->name('settlements.index');
    Route::get('/biaya-layanan', [Admin\BiayaController::class, 'index'])->name('fees.index');

    Route::get('/pengaturan', [Admin\PengaturanController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan', [Admin\PengaturanController::class, 'update'])->name('settings.update');
    Route::post('/pengaturan/qris', [Admin\PengaturanController::class, 'uploadQris'])->name('settings.qris');

    // Panel basis data MySQL (baca tabel lewat ORM) + cadangan .sql.
    Route::get('/basis-data', [Admin\DatabaseController::class, 'index'])->name('database.index');
    Route::get('/basis-data/tabel/{table}', [Admin\DatabaseController::class, 'browse'])->name('database.browse');
    Route::get('/basis-data/ekspor', [Admin\DatabaseController::class, 'export'])->name('database.export');

    // Laporan penjualan (pilih mitra, rentang tanggal, format SQL/CSV/PDF-cetak).
    Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('reports.index');
    Route::get('/laporan/ekspor', [Admin\LaporanController::class, 'export'])->name('reports.export');
});

// Panel phpMyAdmin portable yang ada di public/phpmyadmin.
Route::redirect('/phpmyadmin', '/phpmyadmin/index.php', 302)->name('phpmyadmin');
