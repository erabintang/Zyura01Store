@echo off
setlocal EnableExtensions
chcp 65001 >nul
cd /d "%~dp0"
title ZYURA01 Store - Jalankan Aplikasi

echo ============================================================
echo   ZYURA01 Store - Menjalankan Aplikasi
echo ============================================================
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [GAGAL] PHP tidak ditemukan di PATH.
    echo Pastikan PHP 8.2 atau lebih baru sudah terpasang dan masuk PATH.
    echo.
    pause
    exit /b 1
)

if not exist ".env" (
    echo [INFO] .env belum ada, menyalin dari .env.example ...
    copy /Y ".env.example" ".env" >nul
)

if not exist "vendor\autoload.php" (
    echo [INFO] Folder vendor belum ada, menjalankan composer install ...
    call composer install --no-interaction
    if errorlevel 1 (
        echo [GAGAL] composer install gagal. Periksa koneksi internet lalu coba lagi.
        echo.
        pause
        exit /b 1
    )
)

echo [1/4] Menyiapkan database dan menjalankan migrasi ...
php artisan zyura:setup --no-interaction
if errorlevel 1 (
    echo.
    echo [GAGAL] Penyiapan database gagal. Lihat pesan di atas.
    echo Jika MariaDB bermasalah, periksa storage\mysql\error.log
    echo.
    pause
    exit /b 1
)

echo.
echo [2/4] Memeriksa MariaDB proyek (port 3308) ...
php -r "exit(@fsockopen('127.0.0.1', 3308) ? 0 : 1);"
if errorlevel 1 (
    echo [GAGAL] MariaDB belum berjalan di 127.0.0.1:3308.
    echo Coba jalankan ulang file ini. Bila tetap gagal, periksa storage\mysql\error.log
    echo.
    pause
    exit /b 1
)
echo       MariaDB berjalan.

echo.
echo [3/4] Menjalankan penjadwal pembatalan pesanan kedaluwarsa ...
start "Penjadwal ZYURA01 Store" /MIN cmd /c "php artisan schedule:work"
echo       Penjadwal berjalan di jendela terpisah (minimalkan).

echo.
echo [4/4] Menyalakan server aplikasi di http://127.0.0.1:8001 ...
sc query cloudflared >nul 2>&1
if not errorlevel 1 (
    sc query cloudflared | findstr /I "RUNNING" >nul
    if errorlevel 1 (
        echo       Layanan tunnel Cloudflare belum berjalan, mencoba menyalakan ...
        net start cloudflared >nul 2>&1
        if errorlevel 1 (
            echo       [CATATAN] Tunnel belum bisa dinyalakan dari sini ^(perlu Administrator^).
            echo       Aplikasi lokal tetap bisa dipakai di http://127.0.0.1:8001
        ) else (
            echo       Tunnel Cloudflare berjalan, domain https://zyura01store.web.id siap.
        )
    ) else (
        echo       Tunnel Cloudflare sudah berjalan ^(https://zyura01store.web.id^).
    )
) else (
    echo       [CATATAN] Layanan cloudflared tidak terpasang. Aplikasi lokal tetap jalan.
)

start "Server ZYURA01 Store" cmd /k "php artisan serve --host=127.0.0.1 --port=8001"

rem Tunggu server siap (maksimal sekitar 15 detik), lalu buka browser.
set /a _tunggu=0
:cek_server
php -r "exit(@fsockopen('127.0.0.1', 8001) ? 0 : 1);"
if not errorlevel 1 goto server_siap
set /a _tunggu+=1
if %_tunggu% GEQ 15 goto server_lambat
ping -n 2 127.0.0.1 >nul
goto cek_server

:server_siap
start "" "http://127.0.0.1:8001"
echo.
echo ============================================================
echo   Aplikasi berjalan:
echo     Lokal         : http://127.0.0.1:8001
echo     phpMyAdmin    : http://127.0.0.1:8001/phpmyadmin
echo     Domain publik : https://zyura01store.web.id
echo.
echo   Jendela "Server ZYURA01 Store" HARUS tetap terbuka selama aplikasi dipakai.
echo   Untuk mematikan semua dengan aman, jalankan: matikan-aplikasi.bat
echo ============================================================
echo.
pause
exit /b 0

:server_lambat
echo.
echo [PERINGATAN] Server belum merespons di http://127.0.0.1:8001.
echo Periksa jendela "Server ZYURA01 Store" untuk melihat pesan galatnya.
echo.
pause
exit /b 1
