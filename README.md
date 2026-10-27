# SMEXPO — Marketplace UMKM Binaan Pertamina

Replikasi web marketplace multi-vendor bergaya **SMEXPO Pertamina** dengan **Laravel 12 + Blade**.
Seluruh aset disajikan manual dari `public/assets/` — **tanpa Vite, tanpa NPM, tanpa Node.js**.
Bootstrap 5, FontAwesome 6, dan Google Fonts dimuat lewat CDN di `resources/views/layouts/app.blade.php`.

---

## 1. Ringkasan Fitur

| Area | Fitur |
| --- | --- |
| Beranda | Header gelap bermotif batik (logo, pencarian produk/toko, keranjang, login/register, bendera bahasa), menu kategori dengan underline emas, banner slider penuh, **Katalog Pilihan** 6 ikon emas berborder membulat, Hampers Lebaran, Ada Yang Baru Nih, Video reels, Rekomendasi Toko (banner Official Store + kartu toko), Yang Mungkin Kamu Suka, Paling Laris dengan tombol **Muat Lebih Banyak** |
| Katalog | Filter kategori & sub-kategori, filter provinsi/kabupaten-kota, rentang harga, filter hampers, urutan (relevan/terlaris/terbaru/harga), pencarian |
| Produk | Galeri, harga coret + diskon, info toko, stok/berat/kondisi, ulasan dengan breakdown rating, diskusi (chat ke penjual), produk serupa |
| Auth | Login email/password + Cloudflare Turnstile (fallback mock), Login with Google (Socialite), registrasi, rate limit 5 percobaan/menit |
| Customer | Dashboard Akun Saya, Profil, Ubah password, Rekening bank, Daftar alamat, Wishlist, Hapus akun, Kotak masuk (chat & ulasan), Pesanan Saya |
| Seller | Upgrade customer → seller lewat **Daftar Toko Gratis**, halaman toko publik |
| Checkout | Keranjang per toko, alamat, kurir (Gojek, GrabExpress, Deliveree, JNE), pembayaran VA (BRIVA, BNI, Mandiri, PermataBank), pesanan dipisah otomatis per toko |
| Pesanan | State machine baku + riwayat status, pembayaran simulasi, pembatalan, konfirmasi diterima, ulasan |

### Akun demo (hasil seeder)

| Peran | Email | Password |
| --- | --- | --- |
| Customer | `customer@smexpo.test` | `password` |
| Seller (Uwais Craft) | `uwais-craft@smexpo.test` | `password` |

---

## 2. Instalasi (Windows / macOS / Linux)

Prasyarat: **PHP 8.2+**, ekstensi `pdo_mysql`, `fileinfo`, `openssl`, **Composer 2**, dan **MySQL 8** (Laragon). Node/NPM **tidak diperlukan**.

```bash
# 1. Dependensi PHP
composer install

# 2. Environment
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# 3. Database MySQL Laragon
#    Jalankan MySQL dari Laragon, lalu buat database:
#    C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -u root -e "CREATE DATABASE smexpo_clone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
#    Isi .env:
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=smexpo_clone
#    DB_USERNAME=root
#    DB_PASSWORD=
php artisan migrate:fresh --seed

# 4. Symlink storage (untuk foto profil)
php artisan storage:link

# 5. Jalankan di port 8001 dan izinkan perangkat satu jaringan mengakses
php artisan serve --host=0.0.0.0 --port=8001
```

Buka `http://127.0.0.1:8001` di laptop. Untuk preview di HP yang terhubung ke
Wi-Fi yang sama, buka `http://IP-LAPTOP:8001` (misalnya `http://192.168.1.10:8001`).
Jangan gunakan `http://0.0.0.0:8001` di browser: `0.0.0.0` hanya alamat bind server.
Jika tidak dapat diakses, izinkan PHP pada Windows Firewall untuk jaringan privat.

Atau jalankan sekaligus:

```bash
composer run setup
composer run dev
```

### Konfigurasi opsional

**Login with Google** (tombol sudah tampil; tanpa kredensial akan menampilkan pesan yang jelas):

```env
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://127.0.0.1:8001/auth/google/callback
```

Tambahkan `http://127.0.0.1:8001/auth/google/callback` sebagai **Authorized redirect URI**
di Google Cloud Console → Credentials → OAuth 2.0 Client. Login Google lokal ini untuk
browser di laptop. Untuk menjalankan preview melalui ngrok tanpa mengubah `.env`:

1. Jalankan aplikasi di port `8001`: `composer run dev`.
2. Di terminal lain jalankan: `ngrok http 8001`.
3. Buka alamat HTTPS yang diberikan ngrok di laptop maupun HP. Tetap gunakan hostname
   ngrok yang sama untuk memulai login dan menerima callback.
4. Daftarkan `https://ALAMAT-NGROK/auth/google/callback` sebagai **Authorized redirect URI**
   di Google Cloud Console. Aplikasi memilih callback dari hostname ngrok secara otomatis;
   `.env` tetap tidak berubah. Jika alamat ngrok gratis berubah, daftarkan alamat callback
   baru tersebut juga di Google Cloud Console sebelum mencoba login lagi.

Untuk mengakses preview di HP, gunakan alamat HTTPS ngrok (bukan `127.0.0.1`,
`0.0.0.0`, atau alamat IP laptop). `0.0.0.0` hanya alamat bind server.

**Cloudflare Turnstile** (tanpa kunci, form memakai captcha mock agar demo tetap bisa dicoba):

```env
TURNSTILE_SITE_KEY=...
TURNSTILE_SECRET_KEY=...
```

Saat kedua kunci terisi, widget Turnstile asli otomatis menggantikan mock dan token diverifikasi ke
`https://challenges.cloudflare.com/turnstile/v0/siteverify` (`app/Services/TurnstileService.php`).

---

## 3. Struktur Folder

```
smexpo-clone/
├── app/
│   ├── Http/Controllers/
│   │   ├── HomeController.php              # Beranda + halaman video
│   │   ├── CatalogController.php           # Katalog + filter + detail produk
│   │   ├── StoreController.php             # Direktori & profil toko
│   │   ├── CartController.php              # Keranjang
│   │   ├── CheckoutController.php          # Checkout, order per toko, halaman sukses
│   │   ├── SellerController.php            # Upgrade customer → seller
│   │   ├── PageController.php              # Pusat bantuan
│   │   ├── Auth/{Login,Register,Google}Controller.php
│   │   └── Account/
│   │       ├── DashboardController.php     # Ringkasan + hapus akun
│   │       ├── ProfileController.php       # Validasi profil & avatar ketat
│   │       ├── PasswordController.php
│   │       ├── BankAccountController.php
│   │       ├── AddressController.php
│   │       ├── WishlistController.php
│   │       ├── OrderController.php         # State machine pesanan
│   │       └── InboxController.php         # Chat & ulasan
│   ├── Models/                             # User, Store, Product, Category, Order, ...
│   ├── Services/TurnstileService.php
│   └── Support/helpers.php                 # rupiah(), rupiah_short(), tanggal_id()
├── config/smexpo.php                       # Provinsi/kota, bank, kurir, aturan avatar
├── database/
│   ├── migrations/                         # 4 migrasi domain + tabel bawaan Laravel
│   └── seeders/DatabaseSeeder.php          # 6 kategori utama, 35 produk, 8 toko, pesanan demo
├── public/
│   └── assets/                             # TANPA build tool
│       ├── css/app.css                     # Design system SMEXPO
│       ├── js/app.js                       # Slider, carousel, qty, galeri, copy VA
│       └── img/{banners,products,smexpo-logo.png}
└── resources/views/
    ├── layouts/{app,account}.blade.php
    ├── partials/{navbar,footer,product-card,flash,account-sidebar}.blade.php
    ├── home.blade.php
    ├── catalog/{index,show}.blade.php
    ├── stores/{index,show}.blade.php
    ├── cart/index.blade.php
    ├── checkout/{index,success}.blade.php
    ├── auth/{login,register}.blade.php
    ├── seller/create.blade.php
    ├── account/                             # dashboard, profile, password, banks,
    │   │                                    # addresses, wishlist, delete, orders/, inbox/
    │   └── partials/address-fields.blade.php
    ├── videos/show.blade.php
    └── pages/{about,help,terms}.blade.php
```

---

## 4. Skema Database

| Tabel | Kolom penting | Relasi |
| --- | --- | --- |
| `users` | name, email, password (nullable utk Google), phone, gender, birth_date, avatar, role (`customer/seller/admin`), google_id, last_login_at | hasOne store, hasMany addresses/banks/orders/wishlists/reviews/conversations |
| `categories` | parent_id, name, slug, icon (FontAwesome), sort_order | parent/children, hasMany products |
| `stores` | user_id, name, slug, description, logo, banner, phone, address, province, city, postal_code, is_official, status, rating, followers | belongsTo user, hasMany products/orders |
| `products` | store_id, category_id, name, slug, description, price, discount_price, stock, sold_count, weight, condition, min_order, rating, review_count, is_featured, is_new, is_hamper, is_active | belongsTo store/category, hasMany images/reviews |
| `product_images` | product_id, path, sort_order | |
| `banners` | title, subtitle, image, link, cta_label, sort_order, is_active | |
| `videos` | title, thumbnail, video_url, seller_name, views, sort_order | |
| `addresses` | user_id, label, recipient_name, phone, province, city, district, postal_code, address, is_primary | |
| `bank_accounts` | user_id, bank_name, account_number, account_holder, is_primary | |
| `carts` / `cart_items` | user_id unik / cart_id, product_id, quantity | |
| `wishlists` | user_id, product_id (unik berpasangan) | |
| `orders` | order_number, user_id, store_id, status, subtotal, shipping_cost, discount, total, payment_method, payment_channel, va_number, ipaymu_session_id, ipaymu_transaction_id, ipaymu_payment_url, courier, courier_service, shipping_address (JSON), notes, cancel_reason, paid_at/packed_at/shipped_at/completed_at/cancelled_at | hasMany items/histories |
| `order_items` | order_id, product_id, product_name, product_image, price, quantity, subtotal (snapshot) | |
| `order_status_histories` | order_id, status, note, actor | |
| `reviews` | order_id, product_id, user_id, rating, comment, reply, replied_at | unik per order+produk+user |
| `conversations` / `messages` | user_id, store_id, product_id, subject / sender_id, body, is_read | |

Nomor Virtual Account dibuat dari prefix bank (`88888`, `98888`, `88888`, `77888`) + 10 digit acak.

---

## 5. State Machine Pesanan

Didefinisikan di `app/Models/Order.php`:

```
Belum bayar ──► Menunggu konfirmasi ──► Sedang dikemas ──► Dikirim ──► Selesai
     │                    │                    │
     └────────────────────┴────────────────────┴──► Dibatalkan
```

- `transitionTo()` adalah **satu-satunya pintu** perubahan status: memvalidasi transisi,
  mengisi timestamp (`paid_at`, `packed_at`, dst.), dan menulis `order_status_histories`.
- `timeline()` menghasilkan langkah timeline untuk UI.
- Aksi customer: **Saya sudah bayar** (`pending_payment → waiting_confirmation`),
  batalkan (sebelum dikirim), **Pesanan diterima** (`shipped → completed`), lalu beri ulasan.

---

## 6. Validasi Avatar (ketat)

`app/Http/Controllers/Account/ProfileController.php`:

```php
'avatar' => [
    'nullable',
    'image',
    'mimes:jpg,jpeg,png',
    'max:1024',                                             // 1 MB
    'dimensions:max_width=300,max_height=300',              // 300x300 px
],
```

Pesan error berbahasa Indonesia, file lama dihapus dari disk `public`, dan foto disimpan di
`storage/app/public/avatars` (diakses via `/storage/...`). Aturan batas juga tersedia di
`config/smexpo.php` sehingga mudah diubah.

---

## 7. Komponen Blade

| File | Isi |
| --- | --- |
| `layouts/app.blade.php` | `<head>` CDN Bootstrap/FontAwesome/Google Fonts, navbar, flash, konten, footer, bottom nav mobile, script |
| `layouts/account.blade.php` | Breadcrumb + kolom sidebar + konten dashboard |
| `partials/navbar.blade.php` | Brand, search desktop/mobile, wishlist, keranjang + badge, menu user, CTA kuning, strip kategori |
| `partials/product-card.blade.php` | Gambar kotak penuh, badge diskon/baru/hampers, wishlist, nama 2 baris, harga coret, rating/terjual, ikon truk biru + kota |
| `partials/footer.blade.php` | Tentang, tautan belanja/kategori/bantuan, badge pembayaran & kurir |
| `partials/account-sidebar.blade.php` | Profil, Ubah password, Rekening, Alamat, Wishlist, Pesanan, Kotak Masuk, Ulasan, Toko, Hapus akun |
| `account/partials/address-fields.blade.php` | Field alamat reusable + cascade provinsi → kota |
| `partials/flash.blade.php` | Flash sukses/error + ringkasan validasi |

CSS berada di `public/assets/css/app.css` (design token navy `#0b1b2b`, emas `#d4a24c`, kuning `#ffd53f`).
JavaScript murni di `public/assets/js/app.js` (slider hero, scroll horizontal, stepper qty, galeri, salin VA).

---

## 8. Routing Utama

```
GET  /                          home
GET  /produk                    products.index      (?q, category, sub, province, city, min, max, sort, hampers)
GET  /produk/{slug}             products.show
GET  /toko                      stores.index
GET  /toko/{slug}               stores.show
GET  /keranjang                 cart.index
POST /keranjang/{product}       cart.store          (auth)
GET  /checkout                  checkout.index      (auth)
POST /checkout                  checkout.store      (auth)
GET  /checkout/sukses/{order}   checkout.success    (auth)
GET  /checkout/pembayaran/{order}           checkout.payment         (auth)
GET  /checkout/pembayaran/kembali/{order}   checkout.payment.return  (auth)
GET|POST /checkout/ipaymu/notify            ipaymu.notify            (webhook iPaymu, tanpa CSRF)
GET  /checkout/midtrans/selesai/{order}     checkout.midtrans.finish (auth)
POST /checkout/midtrans/notify              midtrans.notify          (webhook Midtrans, tanpa CSRF)
GET  /daftar-toko               seller.create
POST /daftar-toko               seller.store
GET  /login | /register         auth
GET  /auth/google/redirect      auth.google
GET  /auth/google/callback      auth.google.callback
GET  /akun                      account.dashboard
     /akun/profil, /akun/ubah-password, /akun/rekening, /akun/alamat,
     /akun/wishlist, /akun/pesanan, /akun/pesanan/{order},
     /akun/kotak-masuk/chat, /akun/kotak-masuk/ulasan, /akun/hapus-akun
```

---

## 9. Pengujian

```bash
php artisan test
```

`tests/Feature/MarketplaceTest.php` menguji:

1. Beranda merender semua section.
2. Filter kategori & lokasi.
3. Guest dialihkan dari halaman akun.
4. Login butuh captcha + kredensial valid.
5. Email tetap readonly & avatar 300×300 diterima.
6. Avatar > 300 px ditolak.
7. Avatar > 1 MB ditolak.
8. Avatar non JPG/PNG ditolak.
9. State machine hanya mengizinkan transisi valid.
10. Checkout membuat order, mengosongkan keranjang, mengurangi stok.
11. Customer hanya bisa membuka satu toko.
12. Callback iPaymu dengan signature asli, signature salah, dan callback dobel.

`tests/Feature/FeatureAuditTest.php` mengaudit **seluruh permukaan aplikasi**: setiap halaman GET
untuk tamu/pembeli/penjual/admin, serta aksi tulis keranjang, wishlist, alamat, rekening, chat,
pembatalan/selesai/ulasan pesanan, CRUD produk penjual, CRUD produk & kategori & pengguna & toko
admin, dan penjagaan data milik pengguna lain.

`tests/Feature/MidtransPaymentTest.php` menguji pembuatan transaksi Snap, signature notifikasi
(SHA-512), idempotensi, nominal tidak cocok, status `pending`/`deny`, dan pengecekan status saat
pembeli kembali.

---

## 10. Catatan Demo

- Pembayaran mengikuti gateway aktif (bagian 12): **Midtrans** bila kunci Midtrans diisi,
  lalu **iPaymu** bila hanya kunci iPaymu yang ada, dan **Virtual Account simulasi** bila keduanya kosong.
  Urutannya bisa dipaksa lewat `PAYMENT_DRIVER`. Ongkos kirim dan kurir tetap simulasi.
- Tombol **Simulasikan pembayaran** hanya muncul saat `PAYMENT_DEMO_MODE` aktif (otomatis di
  `APP_ENV=local`/`testing`) supaya pesanan tidak bisa ditandai lunas di produksi.
- Produk, toko, ulasan, dan video berasal dari `DatabaseSeeder`; gambar contoh ada di `public/assets/img/products`.
- Login Google dan Turnstile membutuhkan kredensial pihak ketiga. Tanpa kredensial, aplikasi tetap berjalan
  dengan pesan/captcha mock yang jelas.
- Tidak ada proses build frontend: mengubah CSS/JS cukup mengedit file di `public/assets/` lalu refresh browser.

---

## 11. Pembayaran iPaymu (API v2)

Kredensial diambil dari dashboard iPaymu → **Integration** (Sandbox dan Production terpisah):

```
IPAYMU_BASE_URL="https://sandbox.ipaymu.com/api/v2"   # produksi: https://my.ipaymu.com/api/v2
IPAYMU_VA=          # nomor VA merchant
IPAYMU_API_KEY=     # API Key
IPAYMU_EXPIRED=24          # opsional (default 24)
IPAYMU_EXPIRED_TYPE=hours  # opsional (hours/days/minutes)
```

Selama `IPAYMU_VA`/`IPAYMU_API_KEY` kosong, integrasi nonaktif dan alur lama (VA simulasi +
tombol “Saya sudah bayar”) tetap berjalan utuh.

| Berkas | Peran |
| --- | --- |
| `config/ipaymu.php` | Base URL, VA, API Key, masa berlaku, penanda sandbox |
| `app/Services/IpaymuService.php` | Signature request, `POST /payment`, `POST /transaction`, verifikasi callback |
| `app/Http/Controllers/PaymentController.php` | `pay()`, `paymentReturn()`, `notify()` (webhook) |
| `resources/views/partials/ipaymu-sandbox-help.blade.php` | Panduan uji sandbox di halaman pesanan |

**Alur:** *Bayar Sekarang* → `POST /payment` (ongkir jadi baris produk terpisah agar nominal =
total pesanan) → redirect ke halaman hosted iPaymu → pembeli memilih kanal → iPaymu mengirim
callback ke `notifyUrl` → pesanan menjadi `waiting_confirmation` dan `paid_at` terisi.

Karena respons `POST /payment` hanya berisi `SessionID` + `Url` (tanpa `TransactionId`),
pemeriksaan status di `paymentReturn()` memakai **SessionId** sebagai kunci lookup
(`POST /transaction` menerima keduanya — terverifikasi terhadap API sandbox). Jadi status
tetap terkonfirmasi walau webhook tidak pernah sampai (domain ngrok berganti, tunnel mati).
Endpoint `notify` menerima GET (probe/dashboard) dan membalas 200 tanpa memproses pembayaran;
hanya POST/GET bersignature valid yang mengubah status.

**Aturan signature (terverifikasi dari sample resmi iPaymu):**

- Request: `HMAC-SHA256("POST:VA:sha256(bodyJson):APIKey", APIKey)`, header `va`, `signature`, `timestamp`.
- Body wajib `json_encode($body, JSON_UNESCAPED_SLASHES)`; meng-escape `/` memicu `401 unauthorized signature`.
- Callback: `HMAC-SHA256(json_encode(payload ternormalisasi), VA)`, dikirim di header `X-Signature`.
  Field form kosong menjadi `null` di Laravel (`ConvertEmptyStringsToNull`) dan **harus** dinormalisasi
  menjadi string kosong — bukan literal `"null"` — agar callback asli iPaymu tidak ditolak.

### Menguji di Sandbox

Pada mode sandbox iPaymu **tidak** menerima pembayaran sungguhan; QRIS dan VA yang tampil hanya
contoh (`THIS IS NOT A REAL QRIS — DO NOT SCAN`), jadi bukan kerusakan aplikasi.

1. Jalankan tunnel agar `notifyUrl` bisa dijangkau iPaymu, lalu buka aplikasi lewat URL publik itu:
   `ngrok http 8001 --url https://<domain>.ngrok-free.dev`.
   Bila aplikasi dibuka lewat `127.0.0.1`, halaman pesanan menampilkan peringatan karena notifikasi
iPaymu tidak dapat masuk.
2. Beli produk → *Bayar Sekarang* → pilih kanal (mis. QRIS) di halaman iPaymu.
3. Buka simulator callback iPaymu: <https://sandbox.ipaymu.com/send-notify> (tautan *“Klik Disini”*
pada banner halaman bayar mengarah ke halaman yang sama), pilih Flag **Merchant Ref ID**,
tempel nomor pesanan, status **Success**, lalu SUBMIT.
4. Status pesanan berubah otomatis menjadi *Menunggu konfirmasi* — Response Code dari simulator harus `200`.

Catatan lain:

- `/payment` hanya mengembalikan `SessionID` + `Url` (tanpa `TransactionId`), sehingga `TrxID`
  dicatat dari callback; pengecekan `POST /transaction` baru bisa memakai nilai itu.
- Bila akun mengaktifkan perlindungan pembeli, iPaymu menambahkan **biaya escrow 1,8%** di atas total
  pesanan; kelebihan ini normal, yang diperingatkan sistem hanya kekurangan bayar.
- Untuk produksi iPaymu mensyaratkan **Static IP server + domain terdaftar** (IP & Domain Validation).

---

## 12. Gateway Pembayaran: Midtrans, iPaymu, dan Mode Demo

### Mengapa QRIS/e-wallet iPaymu sandbox tidak bisa dibayar

Ini perilaku iPaymu, bukan kerusakan aplikasi. Pada mode sandbox iPaymu mengembalikan QR contoh:

```
THIS IS NOT A REAL QRIS / DO NOT SCAN / DO NOT PAY / FOR UI TESTING ONLY
```

Akibatnya GoPay/OVO/DANA/ShopeePay menolak dengan pesan seperti *"QR ini belum terdaftar"*.
Simulator iPaymu (<https://sandbox.ipaymu.com/send-notify>) tetap bisa menuntaskan status pesanan,
tetapi tidak ada uang yang berpindah dan tidak ada kanal yang benar-benar dibayar.

Untuk pembayaran yang **benar-benar bisa diselesaikan saat demo**, gunakan **Midtrans sandbox**.

### Pilihan gateway

| `PAYMENT_DRIVER` | Perilaku |
| --- | --- |
| `auto` (default) | Midtrans bila `MIDTRANS_SERVER_KEY` terisi → iPaymu bila `IPAYMU_*` terisi → VA simulasi |
| `midtrans` | Paksa Midtrans (jatuh ke VA simulasi bila kunci kosong) |
| `ipaymu` | Paksa iPaymu |
| `manual` | VA simulasi bawaan aplikasi |

### Midtrans Snap (sandbox yang bisa dibayar)

1. Daftar/masuk ke <https://dashboard.midtrans.com> → pilih environment **Sandbox**.
2. **Settings → Access Keys**: salin *Server Key* dan *Client Key*.
3. Isi `.env`:
   ```
   PAYMENT_DRIVER=auto
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_MERCHANT_ID=
   MIDTRANS_CLIENT_KEY=SB-Mid-client-...
   MIDTRANS_SERVER_KEY=SB-Mid-server-...
   ```
4. **Settings → Payment → Notification URL**:
   `https://<domain-anda>/checkout/midtrans/notify`
   (tanpa ini pun status tetap benar, karena halaman kembali mengecek status langsung ke API Midtrans).
5. `php artisan config:clear`, lalu buka aplikasi → *Bayar Sekarang*.

Kanal yang tersedia di halaman Snap: **QRIS, GoPay, ShopeePay, Virtual Account (BCA/BNI/BRI/
Permata/CIMB), gerai retail (Alfamart/Indomaret), dan kartu kredit/debit**.

Cara menuntaskan pembayaran sandbox:

| Kanal | Cara menyelesaikan |
| --- | --- |
| GoPay | Klik tautan **GoPay Simulator** di halaman bayar, setujui transaksi |
| QRIS | Buka simulator QRIS Midtrans, pilih transaksi `pending`, setujui |
| Virtual Account | Buka simulator VA bank terkait, tekan **Pay** |
| Kartu | Nomor uji `4811 1111 1111 1114`, exp `01/25`, CVV `123`, OTP `112233` |

Setelah disetujui, Midtrans mengirim notifikasi `settlement` ke `/checkout/midtrans/notify`,
pesanan berubah menjadi **Menunggu konfirmasi**, dan pembeli diarahkan kembali ke detail pesanan.

**Keamanan callback:** `signature_key` diverifikasi dengan
`SHA-512(order_id + status_code + gross_amount + server_key)`; nominal harus sama dengan total
pesanan; callback tanpa signature valid dibalas `401` dan tidak mengubah status apa pun.

### Mode demo (simulasi pembayaran)

`PAYMENT_DEMO_MODE` mengaktifkan tombol **Simulasikan pembayaran** untuk menuntaskan alur tanpa
gateway. Nilai bawaan: aktif saat `APP_ENV=local` atau `testing`, nonaktif di produksi. Route
`POST /akun/pesanan/{order}/bayar` juga menolak permintaan saat mode demo mati, sehingga pesanan
tidak bisa ditandai lunas tanpa pembayaran.

### Yang dibutuhkan agar aplikasi siap produksi

| Kebutuhan | Keterangan |
| --- | --- |
| `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` terisi | Wajib sebelum go-live |
| Domain HTTPS + `APP_URL` | Callback gateway dan login Google butuh URL publik |
| Midtrans production (KYC) atau iPaymu production (static IP + domain terdaftar) | Kunci sandbox tidak berlaku untuk transaksi nyata |
| Google OAuth redirect URI | `https://<domain>/auth/google/callback` didaftarkan di Google Cloud Console |
| Cloudflare Turnstile | Isi `TURNSTILE_SITE_KEY` + `TURNSTILE_SECRET_KEY`; bila kosong captcha mock yang dipakai |
| `php artisan storage:link` | Foto profil & gambar produk yang diunggah |
| Queue worker | `php artisan queue:work` bila nanti memakai job/email (queue saat ini `database`) |
| Mail SMTP | `MAIL_*` agar notifikasi email benar-benar terkirim (sekarang `MAIL_MAILER=log`) |
| Backup database & file | MySQL + folder `storage/app/public` |
"# aplikasi-tiruan" 
