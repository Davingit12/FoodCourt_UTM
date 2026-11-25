@echo off
title Food Court UTM - Server Launcher
echo =======================================================
echo   SISTEM INFORMASI TERPADU PENGELOLAAN FOOD COURT UTM
echo   Universitas Trunodjoyo Madura
echo =======================================================
echo.
echo Menjalankan Web Server Lokal PHP di http://localhost:8000 ...
echo Tekan Ctrl+C untuk menghentikan server.
echo.

start "" "http://localhost:8000"
php -S localhost:8000
pause
