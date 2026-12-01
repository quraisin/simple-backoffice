# Dashboard Features — Technical Documentation

Status: Selesai

## Ringkasan implementasi

`GET /dashboard` render server-side melalui `DashboardController`. Controller mengambil count cards, tiga daftar terbaru, dan deret data untuk tiga grafik. Filter grafik dikirim melalui query string GET; kartu ringkasan dan daftar terbaru tidak berubah ketika filter grafik dipakai.

## Route dan authorization

| Route | Method | Middleware/permission | Fungsi |
| --- | --- | --- | --- |
| `dashboard` (`/dashboard`) | GET | `auth`, `active.admin`, `permission:dashboard.access` | Tampilkan ringkasan dan analitik |

Route berada di grup `auth` dan `active.admin` pada `routes/web.php`; permission langsung diberikan kepada user sesuai konfigurasi Spatie. Data dashboard tidak memiliki endpoint API terpisah.

## Kartu ringkasan

Semua kartu menghitung data keseluruhan dan tidak dipengaruhi filter grafik:

- Customer aktif: `Customer::query()->count()`. Global scope SoftDeletes mengecualikan customer terhapus.
- Order selesai: order dengan `status = paid`.
- Cart checkout: cart dengan `status = inactive`. Checkout order mengubah cart aktif menjadi inactive hanya setelah order berhasil dibuat dalam transaksi.

## Daftar terbaru

Controller memuat paling banyak 10 record dengan urutan `created_at` terbaru:

- Order: semua status, termasuk data yang masih terlihat oleh global scope Order.
- Customer: hanya customer aktif (tidak soft-deleted).
- Cart: semua status, dengan relasi customer dan `items_count` untuk menghindari query per baris.

Tabel order menggabungkan nomor invoice, snapshot nama customer, dan email pada kolom identitas; status dan grand total tetap menjadi kolom terpisah. Tabel customer menggabungkan nama, email, dan telepon pada kolom customer, dengan tanggal daftar di kolom tersendiri serta tombol Semua customer yang hanya tampil dengan permission `customers.view`. Tabel cart menampilkan ID, customer, status, dan jumlah item. Link menuju detail order/cart dan daftar modul terkait.

## Grafik dan filter

Satu form GET menerapkan filter bersama pada ketiga grafik:

| Parameter | Nilai/default | Grafik yang dipengaruhi |
| --- | --- | --- |
| `period` | `today` | Semua grafik |
| `date_from`, `date_to` | Wajib jika `period=custom` | Semua grafik |
| `customer_status` | `active` | Demografi customer |
| `revenue_status` | `paid` | Subtotal order |
| `order_status` | `all` | Jumlah order |

Status customer menerima `active`, `inactive`, atau `all`. Query memakai `withTrashed()` agar customer nonaktif dapat dihitung; `inactive` berarti `deleted_at` terisi. Status pendapatan dan order menerima `processing`, `paid`, `cancelled`, atau `all`.

Rentang preset memakai tanggal kalender pada timezone aplikasi:

- `today`: hari ini.
- `7_days`: hari ini dan enam hari sebelumnya.
- `1_month`: satu bulan kalender mundur sampai hari ini, inklusif.
- `6_months`: enam bulan mundur sampai hari ini, inklusif.
- `last_year`: satu tahun mundur sampai hari ini, inklusif.
- `custom`: tanggal `date_from` dan `date_to` inklusif.

`date_from` dan `date_to` divalidasi sebagai `Y-m-d`; tanggal akhir tidak boleh sebelum tanggal awal. Hari ini memakai timezone aplikasi (`Asia/Jakarta`).

Customer dan order dikelompokkan berdasarkan timestamp `created_at`. Nilai grafik customer/order adalah jumlah record. Grafik pendapatan menjumlahkan kolom `orders.subtotal` (sebelum pajak), bukan `grand_total`. Rentang sampai 45 hari memakai bucket harian; rentang lebih panjang memakai bucket bulanan. Bucket kosong diisi nol agar garis grafik tetap kontinu. Grafik SVG dibuat dari data Blade tanpa dependensi JavaScript/chart pihak ketiga. Setiap titik berisi nilai terformat sebagai data attribute; pointer hover atau fokus keyboard memunculkan tooltip SVG dengan label tanggal/periode dan angka (Rupiah untuk grafik pendapatan). Target pointer menggunakan hit area transparan beradius 12 SVG unit, sedangkan ukuran dot tetap 4 unit. Tooltip berukuran 200×55 SVG unit dengan font nilai 14 dan label 13 SVG unit. Elemen `<title>` dan `aria-label` tetap menyediakan teks fallback.

## Data dan batasan

- Customer: `customers.created_at` dan `deleted_at`.
- Order: `orders.created_at`, `status`, dan `subtotal`; soft-deleted order dikecualikan oleh global scope Eloquent.
- Cart: `carts.created_at`, `status`, relasi customer dan `cart_items`.
- Baris grafik yang cocok dimuat sebagai collection lalu dikelompokkan di PHP. Grafik preset dibatasi hingga satu tahun; Custom Date dapat memilih rentang lebih panjang dan karenanya dapat memuat lebih banyak row.
- Status `inactive` pada cart dianggap berhasil checkout berdasarkan lifecycle checkout saat ini. Jika status cart nanti mendapat arti lain, definisi metrik ini perlu disesuaikan.
- Tidak ada cache, pagination daftar dashboard, ekspor, maupun update real-time pada grafik.

## File utama

- Route: `routes/web.php`
- Controller/agregasi: `app/Http/Controllers/DashboardController.php`
- Halaman dashboard: `resources/views/dashboard.blade.php`
- Komponen grafik SVG: `resources/views/dashboard/chart.blade.php`
- Layout bersama: `resources/views/layouts/admin.blade.php`
- Model: `app/Models/Customer.php`, `Cart.php`, `Order.php`
- Lifecycle checkout yang menentukan status cart: `app/Http/Controllers/OrderController.php`
- Requirement: `docs/dashboard-features-requirements.md`

## Validasi implementasi

`php -l` berhasil untuk `DashboardController.php` dan `routes/web.php`; `php artisan view:cache` dan `git diff --check` berhasil. Test suite tidak dijalankan.

Tooltip grafik memakai event `mouseenter`/`mouseleave` dan `focus`/`blur` pada setiap dot, tanpa library pihak ketiga.

---

© 2026 Quraisenterprise. All rights reserved.
