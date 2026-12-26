# Panduan Demo Sidang — ZYURA01 Store

Panduan ini tidak memakai tanggal tetap; jalankan pengecekan pada hari-H demo. Semua
langkah di sini memakai data asli yang ada di proyek tanpa menghapus atau mengulang
database.

## 1. Persiapan 15–30 menit sebelum demo

1. Pastikan laptop/PC menyala dan proyek berada di folder yang benar
   (`D:/skripsi/ZYURA01_STORE`).
2. Backup basis data terlebih dahulu (lihat `docs/panduan-perawatan-aplikasi.md` bagian 2).
   Contoh cepat:
   ```bash
   mkdir -p storage/backups
   storage/mysql/engine/bin/mysqldump.exe --protocol=tcp -h 127.0.0.1 -P 3308 -u root \
     --single-transaction zyura01_store > storage/backups/sebelum-demo-$(date +%Y%m%d-%H%M%S).sql
   ```
3. Jalankan **`jalankan.bat`** (klik dua kali). Tunggu hingga muncul pemberitahuan bahwa
   aplikasi berjalan di <http://127.0.0.1:8001> dan browser terbuka.
4. Pastikan jendela **"Server ZYURA01 Store"** tetap terbuka. Jendela **"Penjadwal ZYURA01 Store"**
   boleh diminimalkan.
5. Cek cepat di browser:
   - <http://127.0.0.1:8001> tampil beranda.
   - <https://zyura01store.web.id> tampil beranda yang sama (butuh internet).
   - <http://127.0.0.1:8001/phpmyadmin> menampilkan phpMyAdmin lokal.
   - <https://zyura01store.web.id/phpmyadmin/> menampilkan **form login**, bukan data
     basis data.
6. Siapkan tab browser untuk akun demo (lihat tabel di bawah). Logout dari sesi sebelumnya
   bila perlu.

> Jangan menjalankan `php artisan zyura:setup --fresh`, `php artisan db:seed --force`,
> atau `php artisan migrate:fresh` saat persiapan demo karena akan menghapus/mengganti
> data asli. `jalankan.bat` memakai `zyura:setup` biasa yang aman untuk data yang sudah ada.

## 2. Akun demo

| Peran | Halaman masuk | Login | Password |
| --- | --- | --- | --- |
| Admin Web | `/admin/masuk` | `zyura01store@gmail.com` | `admin123` |
| Mitra UMKM | `/masuk` | `mitra@zyura01.test` | `password` |
| Bakul Ingser | `/masuk` | `bakul@zyura01.test` | `password` |
| Pembeli | `/masuk` | `pembeli@zyura01.test` | `password` |

Catatan: akun Bakul di data contoh bisa diminta memilih peran di `/pilih-peran` setelah
login; pilih **Bakul**. Jika lupa, cek halaman `/admin/pengguna` atau tanyakan pemilik
data.

## 3. Alur demo yang disarankan (± 15–20 menit)

### A. Pembeli (3–4 menit)

1. Buka beranda dan tunjukkan katalog produk UMKM Brebes, filter kategori, dan pencarian.
2. Buka salah satu produk dari toko Bakul; tunjukkan harga jual publik dan deskripsi yang
   sudah disanitasi.
3. Tambahkan produk ke keranjang, buka `/keranjang`, lalu ke checkout. Tunjukkan bahwa
   keranjang tidak boleh mencampur produk dari dua Mitra berbeda.
4. Tunjukkan chatbot di pojok halaman: tanya produk yang tersedia; chatbot hanya memakai
   produk dari basis data (dan tidak menampilkan produk berstok habis).
5. Buka `/akun` untuk menunjukkan dasbor, pesanan, profil, alamat, wishlist, dan notifikasi
   milik Pembeli.

### B. Bakul Ingser (4–5 menit)

1. Masuk sebagai Bakul dan buka `/bakul`. Tunjukkan **ringkasan per Mitra** (stok, barang
   laku, utang setoran, jatuh tempo) yang baru ditambahkan.
2. Buka `/bakul/etalase`; pilih salah satu produk lalu buka tombol **Status WA**
   (`/bakul/etalase/{id}/status-wa`): foto, harga, dan teks siap salin untuk promosi.
3. Buka `/bakul/restock`: tunjukkan alur titip jual — Bakul mengajukan restock, Mitra
   menyetujui, stok langsung terdistribusi tanpa tagihan pembayaran restock ke Mitra.
4. Buka `/bakul/penjualan-luar`: catat satu penjualan luar website (misalnya WhatsApp atau
   tunai). Jelaskan bahwa stok berkurang dan kewajiban harga dasar ke Mitra ikut tercatat.
5. Buka `/bakul/retur`: tunjukkan pengajuan retur titip jual ke Mitra.
6. Buka `/bakul/pesanan` dan `/bakul/setoran`; tunjukkan bukti setoran/bukti bayar hanya
   dapat dibuka oleh pihak yang berhak (alamat `/bukti/{path}`, bukan berkas publik).

### C. Mitra UMKM (3–4 menit)

1. Masuk sebagai Mitra dan buka `/mitra`: tunjukkan ringkasan dan navigasi.
2. Buka `/mitra/produk` untuk menunjukkan pengelolaan produk dan opsi harga.
3. Buka `/mitra/restock` dan `/mitra/retur`: setujui/tolak permintaan (hati-hati: aksi demo
   akan mengubah data asli; lakukan hanya bila disiapkan atau gunakan data yang memang
   layak didemokan).
4. Buka `/mitra/distribusi`, `/mitra/setoran`, dan `/mitra/pesanan` untuk menunjukkan alur
   stok, tagihan setoran, dan pesanan. Setoran dibuat otomatis saat pesanan selesai.
5. Buka `/mitra/kemitraan` untuk menunjukkan persetujuan kemitraan Bakul.

### D. Admin Web (2–3 menit)

1. Masuk lewat `/admin/masuk` lalu buka `/admin`.
2. Tunjukkan `/admin/pengguna`, `/admin/mitra`, `/admin/bakul`, `/admin/produk`,
   `/admin/pesanan`, `/admin/konfirmasi-bayar`, `/admin/setoran`, `/admin/kategori`,
   `/admin/wilayah`, `/admin/pengaturan`.
3. Buka `/admin/basis-data` untuk menunjukkan panel basis data baca-saja (tidak ada kotak
   SQL bebas).
4. Buka `/phpmyadmin` lokal untuk menunjukkan pengelolaan basis data lewat phpMyAdmin
   portabel.

## 4. Demo fitur teknis tambahan (opsional)

- **Halaman galat berbahasa Indonesia**: buka alamat yang tidak ada, misalnya
  `http://127.0.0.1:8001/tidak-ada` → halaman 404 Indonesia.
- **Keamanan bukti**: coba buka `/bukti/...` tanpa hak akses → ditolak; bukti disimpan di
  disk privat dan dilindungi `ProofController`.
- **Login Google (opsional)**: hanya jalan bila `GOOGLE_CLIENT_ID`,
  `GOOGLE_CLIENT_SECRET`, dan Redirect URI di Google Cloud sudah diisi. Lihat
  `docs/panduan-akses-cloudflare.md`.

## 5. Bila ada kendala saat demo

| Gejala | Tindakan cepat |
| --- | --- |
| Domain `502 Bad Gateway` | Server lokal belum berjalan; pastikan jendela "Server ZYURA01 Store" terbuka dan `http://127.0.0.1:8001` merespons. Layanan `cloudflared` dicek dengan `sc query cloudflared`. |
| Halaman tidak bisa dibuka di 8001 | Jalankan ulang `jalankan.bat`; bila port dipakai, matikan dulu lewat `matikan-aplikasi.bat` lalu jalankan lagi. |
| Data terlihat aneh setelah eksperimen | Hentikan aplikasi, pulihkan dump yang dibuat sebelum demo ke database baru, atau minta bantuan pemulihan; jangan menimpa data asli tanpa cadangan. |
| Tidak ada internet | Tetap demo memakai `http://127.0.0.1:8001`; seluruh fitur inti berjalan lokal. |
| phpMyAdmin lokal tidak mau terbuka | Pastikan alamatnya `http://127.0.0.1:8001/phpmyadmin` (bukan domain) dan MariaDB hidup. |

## 6. Setelah demo

Jalankan **`matikan-aplikasi.bat`** agar semua proses berhenti aman. Simpan dump SQL
terbaru di folder cadangan di luar proyek.
