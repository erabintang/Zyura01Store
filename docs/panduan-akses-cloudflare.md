# Panduan Akses Cloudflare Tunnel & Cloudflare Access — ZYURA01 Store

Panduan ini menjelaskan cara domain `https://zyura01store.web.id` terhubung ke aplikasi
lokal, langkah manual di dashboard Cloudflare/Google Cloud, dan batasan keamanan.

## 1. Arsitektur saat ini

```
Pengguna internet
   │  HTTPS https://zyura01store.web.id
   ▼
Cloudflare Tunnel (layanan Windows "cloudflared", AUTO_START)
   │  meneruskan ke origin http://127.0.0.1:8001
   ▼
php artisan serve --host=127.0.0.1 --port=8001  ──►  Laravel 12 + MariaDB portabel (port 3308)
```

| Komponen | Nilai |
| --- | --- |
| Layanan Windows | `cloudflared` (DISPLAY_NAME "Cloudflared agent"), start otomatis |
| Perintah layanan | `"C:\Program Files (x86)\cloudflared\cloudflared.exe" tunnel run --token-file C:\ProgramData\cloudflared\token` |
| Berkas token | `C:\ProgramData\cloudflared\token` (jangan dibagikan/dicetak isinya) |
| Origin | `http://127.0.0.1:8001` (server harus hidup) |
| Aplikasi | `PUBLIC_URL=https://zyura01store.web.id` di `.env` untuk tautan email |

Aturan `trustProxies` di `bootstrap/app.php` hanya mempercayai `127.0.0.1` dan `::1`, jadi
header `X-Forwarded-*` dari Cloudflare dihormati tanpa mempercayai alamat lain.

Status layanan bisa dicek tanpa PowerShell:

```bash
sc query cloudflared
```

Bila status bukan `RUNNING`:

- Cara paling mudah: buka Command Prompt **sebagai Administrator**, lalu `net start cloudflared`.
- Atau buka `services.msc`, cari **Cloudflared agent**, klik **Start**.
- `jalankan.bat` juga mencoba `net start cloudflared` bila perlu; jika pengguna bukan
  Administrator, kegagalan hanya ditampilkan sebagai catatan dan aplikasi lokal tetap jalan.

## 2. Hal yang sudah terverifikasi

- `https://zyura01store.web.id/` → **HTTP 200**, judul aplikasi benar (± 1,05 detik).
- `https://zyura01store.web.id/phpmyadmin/` → **HTTP 200**, tetapi yang tampil adalah
  **form login phpMyAdmin**, bukan data basis data.
- Header Host domain yang disimulasikan ke server lokal juga memunculkan form login.
- Layanan `cloudflared` berstatus `RUNNING`.

## 3. Langkah manual di dashboard Cloudflare (wajib untuk keamanan)

Tunnel sudah berjalan dan domain sudah meneruskan ke origin, tetapi **kebijakan akses
Cloudflare Access belum bisa diverifikasi/diatur dari mesin pengembang** karena butuh
login dashboard. Lakukan langkah berikut:

### a. Pastikan Public Hostname tunnel

1. Buka <https://one.dash.cloudflare.com/> → **Networks → Tunnels**.
2. Pilih tunnel yang dipakai; pada tab **Public Hostname**, pastikan hostname
   `zyura01store.web.id` mengarah ke service `http://127.0.0.1:8001`.
3. Simpan. (Bila tunnel dikelola lewat token, pengaturan ini biasanya sudah ada di
   dashboard.)

### b. Batasi phpMyAdmin dengan Cloudflare Access

1. Buka **Access → Applications → Add an application → Self-hosted**.
2. Isi:
   - Application name: `ZYURA01 Store - phpMyAdmin`
   - Session duration: misalnya 8 jam
   - Application domain: `zyura01store.web.id`
   - Path: `phpmyadmin` (dan bila perlu tambahkan path kedua `phpmyadmin/*`)
3. Buat kebijakan **Allow**:
   - Include → **Emails** → masukkan email pemilik/admin yang berhak.
   - (Opsional) tambahkan aturan **Bypass** untuk tidak ada; jangan buat kebijakan yang
     membuka tanpa login (Everyone/Everyone on Earth) untuk phpMyAdmin.
4. Simpan. Uji dari perangkat lain/jaringan lain: membuka
   `https://zyura01store.web.id/phpmyadmin/` harus meminta login Cloudflare Access lebih
   dulu, lalu baru menampilkan form login phpMyAdmin (login kedua memakai akun MariaDB
   `zyura_pma`).
5. Ulangi langkah serupa (opsional tetapi disarankan) untuk melindungi panel admin
   `zyura01store.web.id/admin*` dengan kebijakan Allow email admin.

> Penting: kedua lapisan tetap aktif. Cloudflare Access melindungi dari internet sebelum
> menyentuh server, sedangkan `public/phpmyadmin/config.inc.php` tetap mewajibkan login
> MariaDB khusus `zyura_pma` untuk permintaan ber-host domain dan menolak root.

### c. Akses lokal tetap mudah

Di komputer sendiri, `http://127.0.0.1:8001/phpmyadmin` tetap login otomatis sebagai root
lokal selama host adalah `127.0.0.1`/`localhost`/`::1` **dan** pengunjung berasal dari
loopback. Jangan membuka server ke `0.0.0.0`; biarkan tetap di `127.0.0.1`.

## 4. Login Google OAuth (opsional, manual di Google Cloud Console)

Aplikasi memakai Laravel Socialite (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`,
`GOOGLE_REDIRECT_URI` di `.env`). Jika login Google ingin berfungsi di semua alamat,
daftarkan **Authorized redirect URIs** berikut di Google Cloud Console → APIs & Services →
Credentials → OAuth 2.0 Client ID:

- `http://127.0.0.1:8001/auth/google/callback`
- `http://localhost:8001/auth/google/callback`
- `https://zyura01store.web.id/auth/google/callback`

Isi juga `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`, lalu bersihkan cache
konfigurasi bila ada:

```bash
php artisan optimize:clear
```

Redirect URI lokal ditangani agar mengikuti origin yang sedang dibuka (diuji di
`PanelAuditTest`: "redirect uri google mengikuti origin yang dibuka"). Tanpa kredensial
Google, tombol login Google tidak bisa dipakai; login email/password tetap berfungsi.

## 5. Akun MariaDB untuk phpMyAdmin di domain

Konfigurasi `public/phpmyadmin/config.inc.php` membaca:

- `PHPMYADMIN_DB_USER` (default `zyura_pma`)
- `PHPMYADMIN_DB_PASSWORD` (disimpan di `.env`, **jangan ditampilkan/di-commit**)

Akun `zyura_pma` sudah dibuat untuk host `127.0.0.1`, `localhost`, dan `::1` dengan hak
hanya pada database `zyura01_store`. Kata sandi dapat diganti dengan mengubah
`PHPMYADMIN_DB_PASSWORD` di `.env` lalu menyamakan sandi pengguna MariaDB (contoh SQL ada
di `docs/panduan-perawatan-aplikasi.md` bagian 5).

Jangan memberi akun ini akses ke database lain atau hak `GRANT OPTION`; jangan memakai
`root` untuk akses domain.

## 6. Penanganan gangguan tunnel

| Gejala | Pemeriksaan | Solusi |
| --- | --- | --- |
| Domain `502 Bad Gateway` | `curl -I http://127.0.0.1:8001` | Server lokal mati; jalankan `jalankan.bat` dan biarkan jendela server terbuka. |
| Domain tidak bisa dibuka sama sekali | `sc query cloudflared` | Start layanan `cloudflared` (Admin) atau reboot mesin; pastikan internet hidup. |
| Perubahan kode tidak muncul di domain | cek server lokal juga | Pastikan server dijalankan ulang setelah mengubah config/route; cache dibersihkan dengan `php artisan optimize:clear`. |
| phpMyAdmin domain menolak login | cek `PHPMYADMIN_DB_USER`/`PASSWORD` di `.env` dan akun `zyura_pma` | Samakan sandi user MariaDB dengan `.env`; pastikan tidak memakai `root`. |
| Ingin mematikan tunnel sementara | Command Prompt Admin | `net stop cloudflared` (aplikasi lokal tetap bisa dipakai). |

Catatan: saat layanan `cloudflared` berhenti, domain publik tidak tersedia, tetapi
`http://127.0.0.1:8001` tetap berjalan selama `jalankan.bat`/server hidup.
