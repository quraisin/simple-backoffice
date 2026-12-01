# Dashboard Features — Panduan Penggunaan

Dashboard merangkum jumlah customer aktif, order selesai, cart checkout, aktivitas terbaru, serta tren customer, pendapatan, dan order. Gunakan filter analitik untuk mengubah rentang waktu dan status grafik tanpa meninggalkan halaman.

## 1. Akses dashboard dan membaca kartu ringkasan

Buka menu **Dashboard** atau [halaman Dashboard](/dashboard). Akses memerlukan permission `dashboard.access` dan akun admin yang aktif.

Tiga kartu di bagian atas menunjukkan:

- **Customer Aktif**: jumlah customer yang belum soft-deleted.
- **Order Selesai**: jumlah order dengan status `paid`.
- **Cart Berhasil Checkout**: jumlah cart dengan status `inactive`, yang saat ini menandakan checkout berhasil.

Angka kartu menghitung keseluruhan data (bukan hanya rentang tanggal grafik). Mengubah filter analitik tidak mengubah nilai ketiga kartu.

## 2. Mengatur rentang waktu analitik

Pada bagian **Filter Analitik**, pilih rentang waktu. Preset yang tersedia adalah **Today**, **7 Days**, **1 Month**, **6 Months**, **Last Year**, dan **Custom Date**. Setelah memilih rentang dan status yang diinginkan, pilih **Terapkan**. Filter dikirim melalui query string GET; tombol browser kembali juga dapat mengembalikan pilihan filter sebelumnya.

- **Today**: hari ini saja.
- **7 Days**: hari ini dan enam hari sebelumnya (7 tanggal inklusif).
- **1 Month**: dari satu bulan kalender sebelumnya ditambah satu hari hingga hari ini.
- **6 Months**: dari enam bulan kalender sebelumnya ditambah satu hari hingga hari ini.
- **Last Year**: dari satu tahun kalender sebelumnya ditambah satu hari hingga hari ini.
- **Custom Date**: pilih tanggal awal dan akhir; kedua tanggal termasuk dalam rentang.

Rentang preset memakai kalender aplikasi `Asia/Jakarta`. Rentang sampai 45 hari selisih tanggal menggunakan bucket harian; rentang lebih panjang memakai bucket bulanan. Label rentang terpilih ditampilkan di atas filter.

## 3. Memilih tanggal khusus

Pilih **Custom Date** untuk menampilkan **Dari tanggal** dan **Sampai tanggal**. Masukkan kedua tanggal menggunakan format kalender browser, lalu pilih **Terapkan**. Data sejak awal tanggal pertama sampai akhir tanggal kedua dihitung.

Tanggal khusus tidak dibatasi panjang maksimum oleh controller. Rentang yang panjang dapat membutuhkan waktu lebih lama karena data grafik dimuat dan dikelompokkan untuk periode tersebut.

### Validasi tanggal khusus

| Field | Aturan server |
| --- | --- |
| Rentang waktu (`period`) | Opsional; jika dikirim harus salah satu dari `today`, `7_days`, `1_month`, `6_months`, `last_year`, atau `custom`. Default `today`. |
| Tanggal awal (`date_from`) | Opsional untuk preset; jika `period=custom`, wajib. Jika diisi harus cocok dengan format `Y-m-d` dan tanggal kalender valid. |
| Tanggal akhir (`date_to`) | Opsional untuk preset; jika `period=custom`, wajib. Jika diisi harus format `Y-m-d` dan harus sama dengan atau setelah `date_from`. |

Jika tanggal khusus belum lengkap atau tanggal akhir mendahului tanggal awal, server menolak filter. Untuk preset, parameter tanggal yang ikut terkirim tetap harus memenuhi format tanggal bila diisi, tetapi rentang grafik dihitung dari preset.

## 4. Mengatur filter status grafik

Tiga pilihan status mengatur grafik masing-masing secara terpisah. Rentang tanggal yang sama berlaku bagi ketiga grafik.

- **Status customer** (`customer_status`): `Aktif` menghitung customer yang saat ini belum dihapus; `Nonaktif` menghitung customer yang saat ini soft-deleted; `Semua` menghitung keduanya. Default `Aktif`.
- **Status pendapatan** (`revenue_status`): pilih `Processing`, `Paid`, `Cancelled`, atau `Semua`. Default `Paid`.
- **Status order** (`order_status`): pilih `Processing`, `Paid`, `Cancelled`, atau `Semua`. Default `Semua`.

Ketiga nilai status wajib cocok dengan opsi yang tersedia: customer `all|active|inactive`, revenue dan order `all|processing|paid|cancelled`. Nilai yang tidak valid ditolak oleh validasi dashboard.

## 5. Membaca grafik dan tooltip

Dashboard menampilkan tiga grafik tren:

- **Demografi Customer**: jumlah customer yang dibuat pada tiap hari/bulan dalam rentang, mengikuti filter status customer.
- **Pendapatan Subtotal Order**: jumlah kolom subtotal order sebelum pajak, mengikuti filter status pendapatan. Nilai grafik bukan grand total dan bukan jumlah pajak.
- **Jumlah Order**: jumlah order yang dibuat per hari/bulan, mengikuti filter status order.

Periode tanpa data tetap memiliki titik bernilai nol agar garis menunjukkan rentang waktu secara utuh. Total periode ditampilkan di atas grafik. Arahkan pointer ke titik untuk melihat label waktu dan nilai. Titik juga dapat dipilih dengan keyboard (Tab lalu fokuskan titik) untuk menampilkan tooltip yang sama; label aksesibilitas dan teks fallback menjelaskan tanggal dan nilai.

## 6. Membaca data terbaru

Bagian **Data Terbaru** berada di bawah grafik dan menampilkan paling banyak 10 record terbaru per daftar:

- **Order Terbaru** mencakup semua status dan menautkan ke detail order.
- **Customer Aktif Terbaru** hanya menampilkan customer yang belum soft-deleted. Tautan **Semua customer** muncul jika akun memiliki `customers.view`.
- **Cart Terbaru** mencakup semua status dan menautkan ke detail cart.

Daftar terbaru tidak dipengaruhi rentang atau filter status grafik. Gunakan tombol modul terkait untuk membuka daftar lengkap dan filter lanjutan.

## Validasi seluruh filter dashboard

| Parameter | Nilai yang diterima | Default / efek |
| --- | --- | --- |
| `period` | `today`, `7_days`, `1_month`, `6_months`, `last_year`, `custom` | Default `today`; memengaruhi ketiga grafik. |
| `date_from` | Tanggal valid format `Y-m-d`; wajib jika periode custom | Batas awal inklusif. |
| `date_to` | Tanggal valid format `Y-m-d`; wajib jika periode custom; `after_or_equal:date_from` | Batas akhir inklusif. |
| `customer_status` | `all`, `active`, `inactive` | Default `active`; hanya memengaruhi demografi customer. |
| `revenue_status` | `all`, `processing`, `paid`, `cancelled` | Default `paid`; hanya memengaruhi subtotal pendapatan. |
| `order_status` | `all`, `processing`, `paid`, `cancelled` | Default `all`; hanya memengaruhi jumlah order. |

Filter tidak mengubah data. Jika validasi query gagal, Laravel menolak permintaan dan mengembalikan kesalahan validasi. Grafik dan daftar terbaru tidak memakai endpoint API terpisah.

## Permission

- `dashboard.access`: membuka halaman dashboard dan analitik.
- `customers.view`: membuka daftar lengkap customer dari tombol **Semua customer**.
- `orders.view` dan `carts.view`: diperlukan untuk membuka detail order/cart dari daftar terbaru.

Permission diberikan langsung kepada user. Super-admin menerima permission dashboard melalui seeder proyek.

---

© 2026 Quraisenterprise. All rights reserved.
