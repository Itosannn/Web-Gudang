#!/usr/bin/env bash
# Setup cepat SIM Gudang (Linux/macOS). Pastikan MySQL aktif & database "sim_gudang" sudah dibuat.
set -e
composer install
php artisan migrate:fresh --seed --force
echo "Selesai. Menjalankan server di http://localhost:8000"
php artisan serve
