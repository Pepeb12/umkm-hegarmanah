@echo off
title Server UMKM Desa Hegarmanah
cd /d "%~dp0"
echo ===================================================
echo   Menjalankan Server UMKM Desa Hegarmanah (Manual)
echo   Akses di Browser: http://localhost:8000
echo   Tekan Ctrl + C untuk menghentikan server
echo ===================================================
echo.
start http://localhost:8000
php -S localhost:8000
pause

