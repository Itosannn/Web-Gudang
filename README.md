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

## Hak akses

| Halaman | Poli | Gudang | Manajemen |
|---|:-:|:-:|:-:|
| Dashboard, Tiket Saya, detail tiket sendiri | ✔ | ✔ | ✔ |
| Katalog, Buat Permintaan | ✔ | – | – |
| Antrean tiket | – | ✔ | ✔ (lihat) |
| Proses tiket, Permintaan Langsung | – | ✔ | – |
| Stok barang (lihat, kartu stok) | – | ✔ | ✔ |
| Tambah/Edit barang, Penerimaan, Opname | – | ✔ | – |
| Laporan (monitoring, mutasi, pemakaian) | – | ✔ | ✔ |
| Pengguna & Unit | – | – | ✔ |

Akses ke URL di luar hak akses menghasilkan halaman **403** yang rapi.

## Fitur revisi

- **Unduh Monitoring Stok** (menu Laporan → Monitoring Stok): tombol **PDF / Excel / CSV** mengunduh seluruh barang beserta jumlah stok
  (stok, tersedia, minimum, status, ED terdekat, qty kedaluwarsa). Waktu unduh dan nama pengunduh dicantumkan di dalam file
  dan di nama file. Bila filter/pencarian sedang aktif, isi unduhan mengikuti filter itu. CSV memakai pemisah `;` (cocok untuk Excel Indonesia).
- **Barang Masuk multi-barang** (menu Penerimaan Barang, juga tombol "+ Catat Barang Masuk" di Mutasi Barang): satu dokumen bisa memuat
  banyak baris; tiap baris bisa **barang yang sudah ada** atau **barang baru** (otomatis dibuat di daftar barang, kode otomatis `BRG-xxxx` bila dikosongkan).
  Semua baris disimpan atomik; jika ada yang gagal, tidak ada yang tersimpan.

## Fitur revisi 3 (harga, laporan keuangan, buang barang kedaluwarsa)

- **Harga satuan per batch.** Diisi saat Penerimaan Barang (juga saat membuat barang baru dengan stok awal). Bila batch yang sama diterima lagi,
  harga dirata-rata berbobot. Setiap mutasi (masuk, keluar, opname, dibuang) menyimpan harga saat itu sehingga nilai (Rp) selalu bisa dilaporkan.
  Nilai persediaan = stok x harga batch.
- **Laporan Keuangan** (menu Laporan): nilai persediaan, nilai barang masuk, keluar, dibuang, dan selisih opname per periode, ringkasan per kategori,
  dan rincian per barang.
- **Laporan per kategori.** Monitoring Stok, Mutasi Barang, dan Laporan Keuangan punya filter **Kategori** (mis. ATK, Kebersihan, Obat).
  Tombol **PDF / Excel / CSV** mengunduh hanya kategori/filter yang sedang dipilih, lengkap dengan harga, nilai, dan waktu unduh.
- **Barang Kedaluwarsa** (menu Persediaan): daftar batch kedaluwarsa dengan tombol silang (✕) untuk membuang. Stok dan nilai persediaan berkurang, dan
  tercatat di Mutasi Barang sebagai jenis **Dibuang**. Ada juga tombol "Buang Semua". Tombol ✕ juga ada di tabel batch pada Detail Barang. Hanya Petugas Gudang yang dapat membuang.
- Pada database lama, jalankan `php artisan migrate` (migration `2026_12_10_000001_add_price_and_disposal`). Setup baru memakai `migrate:fresh --seed`.

## Fitur revisi 4 (edit harga batch & walk-in per batch)

- **Edit harga di Edit Barang:** halaman Edit Barang menampilkan tabel batch (no. batch, ED, qty) dengan kolom **Harga satuan** yang bisa diubah.
  Nilai persediaan dan pengeluaran berikutnya memakai harga baru; riwayat mutasi lama tidak diubah. Tiap perubahan dicatat di Kartu Stok / Mutasi sebagai jenis **Ubah Harga**
  (qty 0, lengkap dengan harga lama → baru) sebagai jejak audit.
- **Walk-in pilih batch & harga:** pada Permintaan Langsung, tiap baris bisa memilih **batch tertentu** (tampil no. batch, ED, harga, sisa) atau “Otomatis” (FEFO).
  Barang yang sama boleh ditambah di beberapa baris dengan batch/harga berbeda. Mutasi keluar mencatat harga batch yang dipilih, dan detail tiket menampilkan batch + harga serta total nilai barang keluar.

### Versi 2 (file ini)
**Staf Poli melihat harga setiap batch dan dapat memilih batch.** Di Katalog tiap barang menampilkan rentang harga dan tombol “Pilih per batch”; di form Buat Permintaan tiap baris
punya pilihan **Batch & harga** (atau “Otomatis”). Pilihan batch tersimpan di tiket, tampil bagi gudang saat memproses, dan dikeluarkan dari batch tersebut (jumlah disetujui dibatasi sisa batch).
Detail tiket poli menampilkan batch + harga. Saklar: `app/Support/Features.php` → `POLI_PICK_BATCH = true`.


## Alur data stok

Semua perubahan stok lewat `app/Services/StockService.php` (dalam `DB::transaction` + `lockForUpdate`):
`items.stock`, `batches.qty` dan `stock_movements` selalu sinkron. Pengeluaran memakai FEFO (batch kedaluwarsa terdekat dulu),
batch kedaluwarsa tidak bisa dikeluarkan, dan stok tidak pernah minus.

## Tes (opsional)

`php artisan test` (memakai SQLite in-memory, butuh ekstensi `pdo_sqlite`).
