# ZYURA01 Store — FrankenPHP (Octane worker mode)

Mode ini menjalankan Laravel di dalam FrankenPHP dengan **worker**: framework hanya
di-boot sekali, lalu setiap request berikutnya dieksekusi di memori. Hasilnya pindah
halaman terasa instan, dikombinasikan dengan navigasi prefetch/swap di
`public/assets/js/zyura.js`.

## Prasyarat

- PHP 8.2+ (proyek ini: PHP 8.2.12)
- `laravel/octane` sudah ada di `composer.json`
- MySQL (Laragon) dengan database `zyura01_store`

## Menjalankan di Windows (Laragon)

Binary FrankenPHP akan diunduh otomatis oleh Octane saat pertama dijalankan.

```bash
# siapkan cache produksi agar boot worker makin cepat
php artisan optimize

# jalankan FrankenPHP (worker) dengan Caddyfile proyek
php artisan octane:frankenphp \
  --host=127.0.0.1 \
  --port=8001 \
  --workers=auto \
  --caddyfile=konfigurasi-server/frankenphp/Caddyfile
```

Buka `http://127.0.0.1:8001`.

Untuk HTTPS/HTTP2/HTTP3 otomatis (butuh domain publik):

```bash
php artisan octane:frankenphp --https --http-redirect --caddyfile=konfigurasi-server/frankenphp/Caddyfile
```

## Menjalankan di Linux/VPS

```bash
frankenphp run --config konfigurasi-server/frankenphp/Caddyfile --env SERVER_NAME=zyura01.example.com
```

`SERVER_NAME` diisi domain produksi; Caddy mengurus sertifikat TLS.

## Setelah mengubah kode

| Yang diubah | Perintah |
| --- | --- |
| Blade / CSS / JS | tidak perlu restart (worker me-reload file) |
| Config, route, service provider | `php artisan optimize:clear && php artisan optimize` lalu restart Octane |
| Migration | `php artisan migrate --force` lalu restart Octane |

## Catatan performa

- `php artisan optimize` menyatukan config, route, view, dan event cache.
- `--max-requests=500` (default Octane) mendaur ulang worker untuk mencegah memory leak.
- Aset `/assets/*` dan `/storage/*` dikirim langsung oleh Caddy dengan cache 1 tahun.
- Halaman dinamis memakai `Cache-Control: no-cache` supaya data pesanan selalu segar.
- Saat pengembangan, gunakan `php artisan serve` biasa; FrankenPHP dipakai untuk
  pratinjau cepat dan produksi.

## Kalau FrankenPHP gagal diunduh

Fallback tanpa worker tetap cepat: `php artisan optimize` lalu
`php artisan serve --host=127.0.0.1 --port=8001`. Navigasi prefetch di
`zyura.js` tetap berjalan di server mana pun.
