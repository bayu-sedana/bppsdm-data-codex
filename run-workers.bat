@echo off
setlocal

cd /d "%~dp0"

if not exist "artisan" (
    echo [ERROR] File artisan tidak ditemukan di %CD%.
    exit /b 1
)

where php >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan di PATH. Jalankan skrip dari Terminal Laragon.
    exit /b 1
)

php artisan --version >nul 2>nul
if errorlevel 1 (
    echo [ERROR] Laravel tidak dapat dijalankan. Pastikan composer install dan konfigurasi .env sudah selesai.
    exit /b 1
)

if /I "%~1"=="--check" (
    echo [OK] Lingkungan worker PRADATA-MQ siap.
    exit /b 0
)

echo Menjalankan worker PRADATA-MQ...
start "PRADATA-MQ Excel Imports" /D "%~dp0" "%ComSpec%" /k php -d memory_limit=2048M artisan queue:work --queue=excel-imports --sleep=1 --tries=1 --timeout=1800
if errorlevel 1 (
    echo [ERROR] Worker excel-imports gagal dibuka.
    exit /b 1
)

start "PRADATA-MQ KUSUKA Enrichment" /D "%~dp0" "%ComSpec%" /k php artisan queue:work --queue=kusuka-enrichment --sleep=1 --tries=0 --timeout=90
if errorlevel 1 (
    echo [ERROR] Worker kusuka-enrichment gagal dibuka.
    exit /b 1
)

start "PRADATA-MQ Link Checks" /D "%~dp0" "%ComSpec%" /k php artisan queue:work --queue=link-checks --sleep=1 --tries=0 --timeout=130
if errorlevel 1 (
    echo [ERROR] Worker link-checks gagal dibuka.
    exit /b 1
)

echo [OK] Tiga jendela worker telah dibuka. Biarkan semuanya tetap berjalan.
endlocal
