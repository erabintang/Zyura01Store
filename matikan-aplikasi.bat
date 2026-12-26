@echo off
setlocal EnableExtensions
chcp 65001 >nul
cd /d "%~dp0"
title ZYURA01 Store - Matikan Aplikasi

echo ============================================================
echo   ZYURA01 Store - Mematikan Aplikasi
echo ============================================================
echo.

echo [1/3] Menghentikan server aplikasi ...
taskkill /FI "WINDOWTITLE eq Server ZYURA01 Store*" /T /F >nul 2>&1
if errorlevel 1 (
    echo       Server sudah tidak berjalan.
) else (
    echo       Server dihentikan.
)

echo [2/3] Menghentikan penjadwal pesanan ...
taskkill /FI "WINDOWTITLE eq Penjadwal ZYURA01 Store*" /T /F >nul 2>&1
if errorlevel 1 (
    echo       Penjadwal sudah tidak berjalan.
) else (
    echo       Penjadwal dihentikan.
)

echo [3/3] Mematikan MariaDB dengan aman ...
if exist "storage\mysql\engine\bin\mysqladmin.exe" (
    "storage\mysql\engine\bin\mysqladmin.exe" --protocol=tcp -h 127.0.0.1 -P 3308 -u root shutdown >nul 2>&1
    if errorlevel 1 (
        echo       MariaDB sudah tidak berjalan atau port berbeda; dilewati.
    ) else (
        echo       MariaDB dihentikan dengan aman.
    )
) else (
    echo       Program MariaDB proyek tidak ditemukan; dilewati.
)

echo.
echo Tunnel Cloudflare dibiarkan berjalan sebagai layanan Windows.
echo Selesai.
echo.
pause
exit /b 0
