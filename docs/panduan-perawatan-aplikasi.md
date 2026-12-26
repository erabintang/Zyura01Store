# Panduan Perawatan Aplikasi — ZYURA01 Store

Panduan singkat untuk mengoperasikan, mencadangkan, dan merawat aplikasi sehari-hari
tanpa merusak data asli.

## 1. Menyalakan dan mematikan aplikasi

| Kebutuhan | Cara yang benar |
| --- | --- |
| Menyalakan semuanya | Klik dua kali **`jalankan.bat`** di akar proyek. Skrip menyiapkan `.env` bila belum ada, menjalankan `composer install` bila `vendor` belum ada, memanggil `php artisan zyura:setup` (menyalakan MariaDB portabel, migrasi, seeder hanya bila tabel pengguna kosong), memastikan MariaDB di `127.0.0.1:3308` hidup, menyalakan penjadwal (`php artisan schedule:work`), menyalakan server `http://127.0.0.1:8001`, dan membuka browser. |
| Mematikan semuanya dengan aman | Klik dua kali **`matikan-aplikasi.bat`**. Server dan penjadwal dihentikan lewat judul jendelanya, lalu MariaDB dimatikan dengan `mysqladmin ... shutdown` agar berkas data tidak rusak. |
| Menutup jendela | Jendela **"Server ZYURA01 Store"** harus tetap terbuka selama aplikasi dipakai. Menutup paksa jendela/terminal atau mematikan proses `mysqld.exe` dari Task Manager **tidak disarankan** karena berisiko merusak tabel MariaDB saat sedang menulis. |

Jika `jalankan.bat` menemukan MariaDB belum menyala, proses `mysqld.exe` dijalankan sebagai
proses terpisah (jendela tersembunyi) sehingga tetap hidup walau jendela terminal aplikasi
ditutup. Karena itu, biasakan mematikan lewat `matikan-aplikasi.bat`.

Halaman penting:

- Aplikasi lokal: <http://127.0.0.1:8001>
- phpMyAdmin lokal: <http://127.0.0.1:8001/phpmyadmin>
- Domain publik: <https://zyura01store.web.id> (lewat layanan Windows `cloudflared`)

## 2. Pencadangan (backup) basis data

Lakukan backup sebelum perubahan besar, demo, atau pembaruan kode. Data asli proyek ada
di `storage/mysql/data`; **jangan menyalin folder data saat MariaDB sedang berjalan**.
Gunakan dump SQL:

```bash
# Contoh di Git Bash dari akar proyek; folder cadangan sudah di-gitignore
mkdir -p storage/backups
storage/mysql/engine/bin/mysqldump.exe --protocol=tcp -h 127.0.0.1 -P 3308 \
  -u root --single-transaction --routines --triggers --events \
  zyura01_store > storage/backups/zyura01_store-$(date +%Y%m%d-%H%M%S).sql
```

Untuk mencadangkan seluruh folder data saat MariaDB berhenti (misalnya sebelum perbaikan
darurat), hentikan dulu dengan aman lewat `matikan-aplikasi.bat`, lalu salin
`storage/mysql/data` ke folder cadangan di luar proyek. Contoh cadangan yang sudah ada di
mesin pengembang: `D:/skripsi/BACKUP-ZYURA01-20261226-sebelum-perbaikan-mariadb` dan
`D:/skripsi/BACKUP-ZYURA01-20261225-140909`.

### Memulihkan dump ke database baru (disarankan)

Agar data asli tidak tertimpa, buat database baru lalu impor ke sana:

```bash
storage/mysql/engine/bin/mysql.exe --protocol=tcp -h 127.0.0.1 -P 3308 -u root \
  -e "CREATE DATABASE IF NOT EXISTS zyura01_store_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
storage/mysql/engine/bin/mysql.exe --protocol=tcp -h 127.0.0.1 -P 3308 -u root \
  zyura01_store_pulih < storage/backups/zyura01_store-YYYYMMDD-HHMMSS.sql
```

Pulihkan ke `zyura01_store` hanya setelah dump diperiksa. **Jangan** menjalankan
`migrate:fresh`, `db:wipe`, `DROP DATABASE`, atau `php artisan zyura:setup --fresh` pada
database asli karena semuanya menghapus data.

## 3. Rutinitas perawatan

| Frekuensi | Tindakan |
| --- | --- |
| Harian (saat dipakai) | Jalankan `jalankan.bat`; pastikan jendela penjadwal hidup; periksa `storage/logs/laravel.log` untuk `local.ERROR`. |
| Mingguan | Buat dump SQL seperti di atas; simpan salinan di luar folder proyek. |
| Bulanan | Bersihkan sesi kedaluwarsa/berkas sementara phpMyAdmin di `storage/phpmyadmin/` bila membesar; periksa ruang disk `storage/mysql/data` dan `storage/app/private`. |
| Sebelum pembaruan | Backup dump + salin folder proyek (tanpa `vendor` bila mau hemat); baca catatan rilis Laravel/paket. |
| Setelah pembaruan | `composer install`, `php artisan migrate --force` (hanya menambah migrasi baru), lalu jalankan `php artisan test` (tidak menyentuh data asli karena memakai SQLite `:memory:`). |

Penjadwal yang berjalan lewat `schedule:work` menjalankan `php artisan zyura:expire-orders`
setiap 10 menit untuk membatalkan pesanan `pending_payment` yang lewat 24 jam dan
mengembalikan stoknya. Jangan menjalankan perintah itu secara manual pada database asli
tanpa memahami dampaknya; pesanan lama yang sudah lewat batas akan ikut dibatalkan.

## 4. Log dan lokasi berkas penting

| Berkas/Folder | Isi |
| --- | --- |
| `storage/logs/laravel.log` | Galat aplikasi (`local.ERROR`, stack trace) |
| `storage/logs/apache-*.log` | Log bila memakai konfigurasi Apache contoh |
| `storage/mysql/error.log` | Log mesin MariaDB |
| `storage/mysql/console.log`, `console-error.log` | Keluaran proses MariaDB yang dijalankan dari `DatabaseRunner` |
| `storage/app/private/` | Bukti pembayaran, bukti setoran, bukti restock/foto privat (disajikan lewat `/bukti/{path}`) |
| `storage/app/public/` | Berkas publik yang disajikan lewat `/storage/{path}` |
| `storage/phpmyadmin/` | Sesi & cache Twig phpMyAdmin (di luar folder publik) |
| `.env` | Kredensial dan konfigurasi rahasia; **tidak boleh dibagikan/di-commit** |

## 5. Akun dan sandi

- Akun demo bawaan tercantum di `README.md`; ganti sandinya sebelum dipakai serius.
- Admin Web bisa mengelola pengguna lewat `/admin/pengguna` dan basis data lewat
  `/admin/basis-data` (hanya baca).
- Akun MariaDB khusus phpMyAdmin: `PHPMYADMIN_DB_USER` / `PHPMYADMIN_DB_PASSWORD` di `.env`
  (default lokal `zyura_pma`). Akun ini hanya punya hak atas database proyek.
- Untuk mengganti sandi `zyura_pma`: ubah `PHPMYADMIN_DB_PASSWORD` di `.env`, lalu jalankan
  ulang perintah pembuatan/penyamaan user (lihat `docs/panduan-akses-cloudflare.md`) atau
  lakukan lewat phpMyAdmin lokal sebagai `root`:

```sql
ALTER USER 'zyura_pma'@'127.0.0.1' IDENTIFIED BY 'SANDI_BARU';
ALTER USER 'zyura_pma'@'localhost' IDENTIFIED BY 'SANDI_BARU';
ALTER USER 'zyura_pma'@'::1' IDENTIFIED BY 'SANDI_BARU';
FLUSH PRIVILEGES;
```

Jangan menampilkan isi `.env`, sandi, atau token di tangkapan layar/dokumen.

## 6. Pemeliharaan berkas unggahan

- Bukti pembayaran/setoran/restock disimpan di disk privat (`storage/app/private`).
  Jangan memindahkannya ke `public/` dan jangan mengubah aturan otorisasi di
  `app/Http/Controllers/ProofController.php`.
- Foto produk dan avatar publik boleh berada di `storage/app/public`. Bila
  `public/storage` tidak ada (umum di Windows tanpa hak symlink), aplikasi tetap
  menyajikan berkas lewat rute `/storage/{path}`.

## 7. Bila MariaDB bermasalah

Gejala umum: port 3308 tidak mendengarkan, `jalankan.bat` berhenti di langkah penyiapan
database, atau pesan "Aria recovery failed" di `storage/mysql/error.log`.

Urutan penanganan yang aman:

1. **Jangan** menghapus `storage/mysql/data`.
2. Salin cadangan folder data terlebih dahulu (lihat bagian 2).
3. Hentikan semua proses `mysqld.exe` yang tersisa.
4. Untuk kegagalan pemulihan Aria, jalankan `aria_chk` pada tabel yang bermasalah dengan
   buffer sort yang cukup, lalu ulangi bila perlu dengan `-o` (safe-recover):

```bash
cd storage/mysql/data
../engine/bin/aria_chk.exe -r --sort_buffer_size=8M mysql/nama_tabel.MAI
../engine/bin/aria_chk.exe -o --sort_buffer_size=8M mysql/nama_tabel.MAI
```

5. Bila `aria_log.00000001`/`aria_log_control` tidak sinkron, pindahkan berkas
   `aria_log*` ke folder cadangan (jangan dihapus permanen), lalu nyalakan ulang.
6. Jalankan `php artisan zyura:setup --no-interaction`, lalu verifikasi data asli secara
   baca saja: `SELECT COUNT(*) FROM zyura01_store.orders;` dan tabel lain.
7. Bila data sistem MariaDB (`mysql.user`) ikut terdampak, buat ulang akun yang diperlukan
   (root lokal dan `zyura_pma`) lalu uji login aplikasi dan phpMyAdmin.

Riwayat insiden 26 Desember 2026: pemulihan dijalankan dengan `aria_chk -r`, `aria_chk -o`
untuk `mysql/columns_priv.MAI`, dan pemindahan log Aria; data aplikasi tetap utuh
(7 pengguna, 5 pesanan, 1 setoran, 2 Mitra). Akun `zyura_pma` dibuat ulang dan diuji.

## 8. Pembersihan aman

- Cache: `php artisan optimize:clear` (tidak menghapus data).
- Jangan menghapus berkas di `storage/app/private/bukti-bayar` tanpa izin; itu bukti
  transaksi.
- Daftar berkas lama di akar proyek (dokumen/skrip uji lama seperti
  `BLACKBOX-TESTING-SUMMARY.md`, `manual-testing-report.md`,
  `IMPLEMENTASI-SPLIT-PAYMENT.md`, `STATUS-IMPLEMENTASI-3-METODE-PEMBAYARAN.md`,
  `test-blackbox.ps1`, `test-manual.php`, `screenshots/`, `docs/blackbox/`) **belum
  dihapus**; hapus hanya setelah pemilik proyek menyetujui.
