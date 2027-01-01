# POS Inventaris UMKM

[![Tests](https://github.com/meigiyanto/laravel-pos-inventory/actions/workflows/tests.yml/badge.svg)](https://github.com/meigiyanto/laravel-pos-inventory/actions/workflows/tests.yml)

Aplikasi kasir (POS) dan inventaris untuk UMKM dengan banyak cabang:
checkout cepat, stok per cabang berkurang otomatis, shift kasir dengan
rekonsiliasi kas, struk yang bisa dicetak, dan laporan penjualan.

Dibuat untuk toko kelontong/minimarket kecil yang punya lebih dari satu
cabang dan ingin tahu stok serta kas tiap cabang tanpa spreadsheet manual.

![Dashboard](docs/screenshots/dashboard.svg)

![Kasir (POS)](docs/screenshots/pos.svg)

## Fitur yang bekerja

- **Login dan peran**: owner bisa mengakses semua cabang; kasir terikat
  satu cabang. Isolasi cabang ditegakkan di server (form yang dimanipulasi
  ke cabang lain tetap diproses sebagai cabang kasir sendiri, halaman
  transaksi cabang lain ditolak).
- **Master data**: cabang, kategori, produk (SKU dan barcode unik, harga
  beli, harga jual, satuan, stok minimum), stok per cabang, dan peringatan
  stok menipis di dashboard dan halaman stok.
- **Kasir (POS)**: cari produk, ketik SKU/barcode lalu Enter, keranjang,
  ubah jumlah, diskon per transaksi dalam persen, bayar tunai dengan
  hitung kembalian, atau **QRIS manual** (pelanggan membayar ke QR statis
  toko, kasir hanya mencatat — ini bukan payment gateway dan tidak membuat
  QR dinamis).
- **Checkout aman**: berjalan dalam database transaction dengan penguncian
  baris stok (`lockForUpdate`), sehingga stok tidak bisa minus/oversell dan
  checkout yang gagal tidak mengubah apa pun. Setiap checkout membawa token
  idempotensi, jadi klik ganda tidak membuat transaksi dobel.
- **Struk** yang bisa dicetak (halaman print-friendly), riwayat transaksi
  per cabang, dan **void khusus owner** dengan alasan wajib yang
  mengembalikan stok.
- **Shift kasir**: buka shift dengan modal awal, kasir hanya bisa checkout
  saat shift terbuka, tutup shift dengan hitung kas fisik dan selisih
  terhadap kas yang seharusnya (modal awal + penjualan tunai shift itu;
  QRIS manual tidak masuk laci).
- **Inventaris**: stok masuk dari supplier (nama supplier teks), penyesuaian
  stok opname dengan alasan wajib, transfer stok antar cabang, dan riwayat
  pergerakan stok (`stock_movements`) untuk semua perubahan: penjualan,
  void, stok masuk, penyesuaian, transfer, dan stok awal.
- **Dashboard dan laporan**: penjualan hari ini (total, jumlah transaksi,
  tunai vs QRIS manual), penjualan per cabang untuk owner, produk terlaris
  7 hari, stok menipis, laporan penjualan per rentang tanggal, dan ekspor
  CSV (pemisah `;`, siap dibuka di Excel).

![Stok per cabang](docs/screenshots/stock.svg)

![Shift kasir](docs/screenshots/shift.svg)

![Struk](docs/screenshots/receipt.svg)

## Stack

- **Laravel 13** (`laravel/framework ^13.17`, teruji 13.50.0)
- **PHP 8.4** (`composer.json` mensyaratkan `^8.4`, teruji 8.4.28)
- **Tailwind CSS 3** (`tailwindcss ^3.4`, teruji 3.4.19) dibangun dengan
  Vite 6 + PostCSS
- **MariaDB 13** (teruji 13.1.2) lewat koneksi native `mariadb` Laravel 13

Aset hasil `npm run build` (`public/build`) sengaja ikut di repo agar
aplikasi bisa jalan tanpa Node, misalnya di Termux. Bangun ulang hanya bila
mengubah CSS/JS: `npm install && npm run build`.

## Cara menjalankan

Syarat: PHP 8.4 dengan ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`,
`zip`, `bcmath`, `intl`, dan MariaDB 13 yang berjalan.

```bash
git clone https://github.com/meigiyanto/laravel-pos-inventory.git
cd laravel-pos-inventory
composer install
cp .env.example .env
php artisan key:generate
```

Buat database dan user di MariaDB, lalu sesuaikan `DB_USERNAME` dan
`DB_PASSWORD` di `.env` (`.env.example` memakai database `pos_inventaris`,
host `127.0.0.1`, port `3306`):

```sql
CREATE DATABASE pos_inventaris;
CREATE USER 'pos'@'127.0.0.1' IDENTIFIED BY 'pos';
GRANT ALL PRIVILEGES ON pos_inventaris.* TO 'pos'@'127.0.0.1';
```

```bash
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Buka <http://127.0.0.1:8000> — akan diarahkan ke halaman login.

Seeder bersifat idempoten: dijalankan dua kali tidak menggandakan data demo
(2 cabang, 3 akun, 18 produk toko kelontong dengan stok per cabang, 3
transaksi contoh yang dibuat lewat jalur checkout yang sama, dan satu shift
kasir Pusat yang terbuka).

### Akun demo

Kata sandi semua akun demo: `password`

| Peran | Email |
|---|---|
| Owner (semua cabang) | `owner@demo.test` |
| Kasir Cabang Pusat | `kasir.pusat@demo.test` |
| Kasir Cabang Sokaraja | `kasir.sokaraja@demo.test` |

### Catatan Termux (Android)

Target pemakaian lokalnya termasuk Termux + MariaDB. Aset CSS/JS sudah
terbangun di repo, jadi Node tidak wajib di perangkat. Yang perlu dicek di
perangkat sendiri (belum teruji di perangkat fisik): ketersediaan paket
PHP 8.4 dan MariaDB 13 di Termux ARM 32-bit, serta ekstensi PHP di atas.
Jalankan server dari root repo dengan perintah yang sama seperti di atas.

## Test

Test feature PHPUnit berjalan terhadap **MariaDB sungguhan** di database
khusus `pos_inventaris_test` (bukan SQLite), sesuai stack di atas:

```sql
CREATE DATABASE pos_inventaris_test;
GRANT ALL PRIVILEGES ON pos_inventaris_test.* TO 'pos'@'127.0.0.1';
```

```bash
php artisan test
```

CI GitHub Actions (`.github/workflows/tests.yml`) menjalankan build
Tailwind dan seluruh test ini otomatis setiap push ke `main` dan setiap
pull request, di PHP 8.4 + MariaDB 13.1.

Terakhir terverifikasi: **23 test lulus (133 assertion)** di PHP 8.4.28 +
MariaDB 13.1.2, mencakup antara lain: checkout mengurangi stok cabang yang
benar dan mencatat pergerakan stok, oversell ditolak atomik, klik ganda
dengan token idempotensi tidak menggandakan transaksi, void owner
mengembalikan stok dan kasir tidak bisa void, kasir tidak bisa menjual stok
cabang lain, checkout tanpa shift terbuka ditolak, selisih kas saat tutup
shift, transfer antar cabang dengan dua pergerakan stok, dan penyesuaian
tanpa alasan ditolak.

## Batasan jujur

Proyek ini **final sebagai proyek portofolio/demo**, belum siap produksi
untuk toko sungguhan. Yang belum ada atau belum teruji:

- QRIS hanya pencatatan manual; tidak ada payment gateway, QR dinamis, atau
  verifikasi pembayaran otomatis.
- Belum ada backup database terjadwal, pengerasan sesi, dan rate limit
  login selain throttle bawaan rute login.
- Struk adalah halaman web print-friendly; printer thermal asli belum
  teruji.
- Belum ada manajemen pengguna dari UI (akun dibuat lewat seeder/database),
  multi-harga per cabang, pajak, atau pelanggan/member.
- Lisensi belum ditentukan.

## Struktur singkat

- `app/Services/CheckoutService.php` — checkout atomik + void.
- `app/Services/StockService.php` — satu-satunya jalur perubahan stok,
  selalu mencatat `stock_movements`.
- `app/Services/ShiftService.php` — buka/tutup shift dan selisih kas.
- `database/seeders/DatabaseSeeder.php` — data demo idempoten.
- `tests/Feature/` — test checkout, shift/stok, akses, dan laporan.
