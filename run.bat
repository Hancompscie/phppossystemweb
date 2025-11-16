@echo off
chcp 65001 >nul
title POS System - Toko Serba Ada
echo.
echo ==================================================
echo              🏪 POS SYSTEM STARTER
echo ==================================================
echo.

:: Check if PHP is available
echo 🔍 Checking PHP installation...
php --version >nul 2>&1
if %errorlevel% == 0 (
    echo ✅ PHP ditemukan di system
    goto start_server
)

:: Check common PHP locations
echo 🔍 Mencari PHP di lokasi umum...

if exist "C:\php\php.exe" (
    echo ✅ PHP ditemukan di: C:\php
    set PATH=C:\php;%PATH%
    goto start_server
)

if exist "C:\xampp\php\php.exe" (
    echo ✅ PHP ditemukan di: C:\xampp\php
    set PATH=C:\xampp\php;%PATH%
    goto start_server
)

if exist "D:\xampp\php\php.exe" (
    echo ✅ PHP ditemukan di: D:\xampp\php
    set PATH=D:\xampp\php;%PATH%
    goto start_server
)

:: PHP not found
echo.
echo ❌ ERROR: PHP tidak ditemukan!
echo.
echo 📥 SILAHKAN INSTALL PHP DARI:
echo https://windows.php.net/downloads/releases/php-8.2.13-Win32-vs16-x64.zip
echo.
echo Atau install XAMPP:
echo https://www.apachefriends.org/download.html
echo.
echo Extract PHP ke: C:\php
echo.
pause
exit

:start_server
echo.
echo 📁 Project directory: %CD%
echo 🌐 Server akan berjalan di: http://localhost:8000
echo 📱 Bisa diakses dari HP: http://192.168.1.x:8000
echo ⏹️  Tekan Ctrl+C untuk menghentikan server
echo.
echo 🚀 Memulai POS System...
echo ==================================================
echo.

:: Create necessary folders if not exist
if not exist "data" mkdir data
if not exist "css" mkdir css
if not exist "js" mkdir js

:: Start PHP development server
php -S localhost:8000

:: If server stops
echo.
echo Server berhenti.
pause