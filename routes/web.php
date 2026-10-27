<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Account\BankAccountController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\InboxController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
use App\Http\Controllers\Seller\StoreSettingsController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StoreController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SMEXPO — Marketplace UMKM Binaan Pertamina
|--------------------------------------------------------------------------
| Monolit Laravel + Blade. Tidak ada Vite/NPM: seluruh aset ada di
| public/assets dan dimuat langsung melalui tag <link>/<script>.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [CatalogController::class, 'index'])->name('products.index');
Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/toko', [StoreController::class, 'index'])->name('stores.index');
Route::get('/toko/{store:slug}', [StoreController::class, 'show'])->name('stores.show');
Route::get('/video/{video}', [HomeController::class, 'video'])->name('videos.show');

Route::post('/chat/{store}', [InboxController::class, 'start'])->middleware('auth')->name('chat.start');

Route::view('/tentang', 'pages.about')->name('pages.about');
Route::get('/bantuan', [PageController::class, 'help'])->name('pages.help');
Route::view('/syarat-ketentuan', 'pages.terms')->name('pages.terms');

/* ----------------------------------------------------------------
 | Autentikasi
 ----------------------------------------------------------------*/
Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/* ----------------------------------------------------------------
 | Keranjang & checkout
 ----------------------------------------------------------------*/
Route::get('keranjang', [CartController::class, 'index'])->name('cart.index');
Route::middleware('auth')->group(function (): void {
    Route::post('keranjang/{product}', [CartController::class, 'store'])->name('cart.store');
    Route::patch('keranjang/item/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('keranjang/item/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
});

Route::get('checkout', [CheckoutController::class, 'index'])->middleware('auth')->name('checkout.index');
Route::post('checkout', [CheckoutController::class, 'store'])->middleware('auth')->name('checkout.store');
Route::get('checkout/sukses/{order}', [CheckoutController::class, 'success'])->middleware('auth')->name('checkout.success');

/* ----------------------------------------------------------------
 | Pembayaran iPaymu (API v2 Sandbox)
 |   - pay            : buat sesi hosted checkout, lalu redirect ke iPaymu
 |   - payment.return : pembeli kembali dari halaman bayar iPaymu
 |   - notify         : webhook callback iPaymu (tanpa sesi & tanpa CSRF,
 |                      keasliannya dijamin lewat header X-Signature)
 ----------------------------------------------------------------*/
Route::get('checkout/pembayaran/{order}', [PaymentController::class, 'pay'])
    ->middleware('auth')->name('checkout.payment');
Route::get('checkout/pembayaran/kembali/{order}', [PaymentController::class, 'paymentReturn'])
    ->middleware('auth')->name('checkout.payment.return');
// GET diterima agar probe browser / "Tes Notify" tidak memunculkan error
// 405 Method Not Allowed; pembayaran hanya diproses dari request bersignature.
Route::match(['get', 'post'], 'checkout/ipaymu/notify', [PaymentController::class, 'notify'])
    ->withoutMiddleware([ValidateCsrfToken::class])->name('ipaymu.notify');

/* ----------------------------------------------------------------
 | Pembayaran Midtrans Snap (QRIS, GoPay, ShopeePay, VA, kartu)
 |   Sandbox Midtrans benar-benar dapat diselesaikan sehingga cocok
 |   untuk demo; iPaymu sandbox hanya menampilkan contoh QRIS.
 ----------------------------------------------------------------*/
Route::get('checkout/midtrans/selesai/{order}', [PaymentController::class, 'midtransFinish'])
    ->middleware('auth')->name('checkout.midtrans.finish');
Route::post('checkout/midtrans/notify', [PaymentController::class, 'midtransNotify'])
    ->withoutMiddleware([ValidateCsrfToken::class])->name('midtrans.notify');

/* ----------------------------------------------------------------
 | Daftar toko (upgrade customer -> seller)
 ----------------------------------------------------------------*/
Route::get('daftar-toko', [SellerController::class, 'create'])->middleware('auth')->name('seller.create');
Route::post('daftar-toko', [SellerController::class, 'store'])->middleware('auth')->name('seller.store');

/* ----------------------------------------------------------------
 | Akun Saya
 ----------------------------------------------------------------*/
Route::middleware('auth')->prefix('akun')->name('account.')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profil/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::get('ubah-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('ubah-password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('rekening', [BankAccountController::class, 'index'])->name('banks.index');
    Route::post('rekening', [BankAccountController::class, 'store'])->name('banks.store');
    Route::delete('rekening/{bankAccount}', [BankAccountController::class, 'destroy'])->name('banks.destroy');

    Route::get('alamat', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('alamat/{address}/utama', [AddressController::class, 'setPrimary'])->name('addresses.primary');

    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::get('pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('pesanan/{order}/bayar', [OrderController::class, 'pay'])->name('orders.pay');
    Route::post('pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('pesanan/{order}/selesai', [OrderController::class, 'complete'])->name('orders.complete');
    Route::post('pesanan/{order}/ulasan', [OrderController::class, 'review'])->name('orders.review');

    Route::get('kotak-masuk/chat', [InboxController::class, 'chats'])->name('inbox.chats');
    Route::get('kotak-masuk/chat/{conversation}', [InboxController::class, 'chat'])->name('inbox.chat');
    Route::post('kotak-masuk/chat/{conversation}', [InboxController::class, 'send'])->name('inbox.chat.send');
    Route::get('kotak-masuk/ulasan', [InboxController::class, 'reviews'])->name('inbox.reviews');

    Route::get('hapus-akun', [DashboardController::class, 'deleteAccount'])->name('delete');
    Route::delete('hapus-akun', [DashboardController::class, 'destroy'])->name('destroy');
});

/* ----------------------------------------------------------------
 | Panel Penjual — dashboard toko, statistik, CRUD produk, pesanan
 ----------------------------------------------------------------*/
Route::middleware(['auth', 'seller'])->prefix('toko-saya')->name('seller.')->group(function (): void {
    Route::get('/', [SellerDashboardController::class, 'index'])->name('dashboard');

    Route::get('produk', [SellerProductController::class, 'index'])->name('products.index');
    Route::get('produk/buat', [SellerProductController::class, 'create'])->name('products.create');
    Route::post('produk', [SellerProductController::class, 'store'])->name('products.store');
    Route::get('produk/{product}/edit', [SellerProductController::class, 'edit'])->name('products.edit');
    Route::put('produk/{product}', [SellerProductController::class, 'update'])->name('products.update');
    Route::delete('produk/{product}', [SellerProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('produk/{product}/aktif', [SellerProductController::class, 'toggleActive'])->name('products.toggle');
    Route::delete('produk/{product}/gambar/{image}', [SellerProductController::class, 'destroyImage'])->name('products.images.destroy');

    Route::get('pesanan', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{order}', [SellerOrderController::class, 'show'])->name('orders.show');
    Route::post('pesanan/{order}/proses', [SellerOrderController::class, 'advance'])->name('orders.advance');

    Route::get('pengaturan', [StoreSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('pengaturan', [StoreSettingsController::class, 'update'])->name('settings.update');
});

/* ----------------------------------------------------------------
 | Panel Super Admin — kelola pengguna, toko, kategori, produk, pesanan
 ----------------------------------------------------------------*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('pengguna/buat', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('pengguna', [AdminUserController::class, 'store'])->name('users.store');
    Route::patch('pengguna/{user}/peran', [AdminUserController::class, 'updateRole'])->name('users.role');
    Route::delete('pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::get('toko', [AdminStoreController::class, 'index'])->name('stores.index');
    Route::patch('toko/{store}/status', [AdminStoreController::class, 'updateStatus'])->name('stores.status');
    Route::patch('toko/{store}/resmi', [AdminStoreController::class, 'toggleOfficial'])->name('stores.official');

    Route::get('kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('produk', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('produk/buat', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('produk', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('produk/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('produk/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('produk/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('produk/{product}/aktif', [AdminProductController::class, 'toggleActive'])->name('products.toggle');

    Route::get('pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
});
