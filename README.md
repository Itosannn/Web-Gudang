# SIM Gudang – Puskesmas Halmahera

Laravel 12 (PHP 8.2+) · Tailwind CSS (CDN) · Alpine.js · MySQL

## Menjalankan (3 langkah)

1. **Buat database MySQL** bernama `sim_gudang` (mis. lewat phpMyAdmin atau `mysql -u root -e "CREATE DATABASE sim_gudang"`).
   Bila user/password MySQL Anda bukan `root` / kosong, ubah `DB_USERNAME` dan `DB_PASSWORD` di file `.env`.
2. Jalankan **`setup.bat`** (Windows) atau **`./setup.sh`** (Linux/macOS). Skrip ini menjalankan:
   ```
   composer install
   php artisan migrate:fresh --seed
   php artisan serve
   ```
3. Buka **http://localhost:8000**

> `.env` sudah disertakan lengkap dengan `APP_KEY`. Folder `vendor/` tidak ikut di zip, jadi `composer install` wajib dijalankan sekali.
> Tailwind & Alpine dimuat dari CDN, jadi browser perlu koneksi internet (tidak perlu `npm install`).

## Akun demo (password: `password`)

| Role | Email |
|---|---|
| Manajemen / Admin | admin@halmahera.test |
| Petugas Gudang | gudang@halmahera.test |
| Staf Poli (Poli Umum) | poli@halmahera.test |
| Staf Poli (Poli Gigi) | poligigi@halmahera.test |
