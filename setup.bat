@echo off
call composer install
if errorlevel 1 exit /b 1
php artisan migrate:fresh --seed --force
if errorlevel 1 exit /b 1
echo Selesai. Server berjalan di http://localhost:8000
php artisan serve
