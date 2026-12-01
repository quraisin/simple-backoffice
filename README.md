# Simple Backoffice

Simple Backoffice adalah aplikasi dashboard internal untuk mengelola operasional katalog dan transaksi. Aplikasi ini menyediakan satu tempat bagi admin untuk mengelola produk, customer, cart, order, akses pengguna, dan melihat ringkasan bisnis.

Customer tidak masuk ke aplikasi. Akun login hanya digunakan oleh admin dan super-admin.

## Fitur utama

- **Autentikasi dan akses** — login admin, sesi terlindungi, role, serta permission yang diberikan langsung kepada pengguna.
- **Admin Management** — buat dan kelola akun admin, role, permission, status aktif, verifikasi email manual, reset password, serta audit perubahan.
- **Product Management** — kelola informasi produk, harga normal/promo, gambar, status, stok, import/export CSV, dan histori perubahan.
- **Product Category Management** — kelola kategori parent/child dan relasinya dengan produk.
- **Customer Management** — kelola kontak customer dan lihat cart, order, serta audit yang terkait.
- **Cart Management** — siapkan cart customer, kelola item dan quantity, lihat harga/pajak, dan mulai checkout.
- **Orders Management** — buat order melalui checkout cart, catat pembayaran transfer, batalkan order, pulihkan stok, dan cetak invoice.
- **Dashboard** — lihat ringkasan customer/order/cart, grafik customer, subtotal pendapatan dan jumlah order, serta daftar data terbaru.
- **Documentation** — baca requirements, dokumentasi teknis, dan panduan penggunaan interaktif per fitur dari dalam aplikasi.

## Cara kerja singkat

1. Admin menyiapkan kategori dan katalog produk, lalu mencatat stok.
2. Admin membuat cart untuk customer dan menambahkan produk.
3. Checkout cart membuat order, mengambil snapshot informasi customer dan produk, serta mengurangi stok.
4. Order dimulai dengan status `processing`; admin dapat menandai pembayaran sebagai `paid` atau membatalkan order untuk mengembalikan stok.

Cart menghitung pajak 11%. Nilai transaksi dan snapshot order disimpan dalam IDR. Customer dan produk yang sudah diarsipkan menggunakan soft delete pada modul terkait; histori transaksi tetap dipertahankan.

## Teknologi

- PHP 8.3 dan Laravel 13
- PostgreSQL
- Blade dan Livewire
- Spatie Laravel Permission untuk role dan permission
- Vite, Tailwind CSS, dan JavaScript untuk aset antarmuka

## Persyaratan menjalankan proyek

- PHP 8.3 atau lebih baru dengan ekstensi yang diperlukan Laravel
- Composer
- PostgreSQL dan database yang sudah dibuat
- Node.js dan npm

## Instalasi lokal

1. Pasang dependency PHP:

   ```sh
   composer install
   ```

2. Buat file environment dan application key:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

3. Atur `.env` untuk database PostgreSQL yang sudah dibuat. Contoh konfigurasi:

   ```dotenv
   APP_NAME="Simple Backoffice"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000
   APP_TIMEZONE=Asia/Jakarta

   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=simple_backoffice
   DB_USERNAME=postgres
   DB_PASSWORD=your-local-password
   ```

4. Jalankan migrasi dan seeder untuk menyiapkan tabel, permission, akun super-admin, serta data customer contoh:

   ```sh
   php artisan migrate --seed
   ```

   Akun awal untuk pengembangan dibuat oleh `DatabaseSeeder`. Periksa kredensial awal pada file seeder dan ganti sebelum aplikasi digunakan di lingkungan bersama atau produksi.

5. Pasang dependency frontend dan buat symlink untuk gambar produk:

   ```sh
   npm install
   php artisan storage:link
   ```

6. Jalankan server Laravel dan Vite di dua terminal:

   ```sh
   php artisan serve
   ```

   ```sh
   npm run dev
   ```

   Buka `http://localhost:8000` untuk masuk ke backoffice. Untuk membuat aset produksi, jalankan `npm run build`.

## Dokumentasi

Dokumentasi lengkap tersedia pada menu **Documentation** setelah login. Dokumen proyek juga berada di direktori [`docs/`](docs/), dikelompokkan menurut fitur:

- Requirements dan dokumentasi teknis untuk fitur yang tersedia.
- Panduan penggunaan interaktif untuk Admin Management, Product Management, Product Category Management, Customer Management, Cart Management, Orders Management, dan Dashboard.

Panduan di dalam aplikasi menjelaskan alur penggunaan, validasi input, permission, serta batasan fitur yang diterapkan.

## Perintah pengembangan

```sh
php artisan migrate --seed
php artisan test
npm run dev
```

Perintah `php artisan test` menjalankan test suite Laravel. Test suite tidak otomatis dijalankan saat instalasi.

---

© 2026 Quraisenterprise. All rights reserved.
