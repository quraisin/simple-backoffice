# Project Requirements

Status: Baseline project requirements

## Tujuan

Membangun website dashboard backoffice untuk mengelola admin, customer, produk, kategori produk, cart, order, role, dan permission.

## Stack

- Laravel 13
- PHP 8.3
- PostgreSQL
- HTML dan CSS
- Blade dan Livewire
- Laravel Reverb dan WebSocket
- Spatie Laravel Permission

## Urutan fitur

Urutan berikut menjadi roadmap implementasi. Setiap fitur dimulai setelah requirement-nya dikumpulkan dan didokumentasikan.

| Urutan | Fitur | Status |
| --- | --- | --- |
| 1 | [Authentication dan Authorization](authentication-authorization-requirements.md) | Selesai |
| 2 | [Admin Management](admin-management-requirements.md) | Selesai |
| 3 | [Product Management](product-management-requirements.md) | Selesai |
| 4 | [Product Category Management](product-category-management-requirements.md) | Selesai |
| 5 | [Customer Management](customer-management-requirements.md) | Selesai |
| 6 | [Cart Management](cart-management-requirements.md) | Selesai |
| 7 | [Orders Management](orders-management-requirements.md) | Selesai |
| 8 | [Dashboard Features](dashboard-features-requirements.md) | Selesai |

Role dan permission dikelola sebagai bagian dari authorization dan Admin Management; permission diberikan langsung kepada user, bukan kepada role.

## Cara kerja dan dokumentasi

- Kerjakan fitur satu per satu mengikuti urutan roadmap.
- Sebelum mulai mengimplementasikan sebuah fitur, kumpulkan requirement dan buat dokumen requirement untuk fitur tersebut.
- Perbarui dokumen requirement setiap ada perubahan atau keputusan baru.
- Setelah implementasi fitur selesai, buat dokumentasi teknis yang menjelaskan route, data, proses, authorization, dan file utama yang terlibat.
- Gunakan dokumen requirement fitur sebagai acuan implementasi dan dokumentasi teknis sebagai catatan perilaku sistem yang sudah dibuat.
- Sediakan menu Documentation dalam dashboard yang merender dokumen Markdown ke halaman website dan mengelompokkannya berdasarkan fitur. Project Requirements berada di kategori General; session handoff bersifat internal dan tidak ditampilkan.
- Semua dokumen menampilkan copyright Quraisenterprise.

## Requirement awal Authentication dan Authorization

- Hapus route, tampilan Blade, dan halaman authentication bawaan Laravel yang disediakan starter kit; ganti dengan halaman khusus bergaya sederhana dan profesional.
- Halaman dashboard dan authentication menggunakan tema dark/night.
- Login admin menggunakan email dan password.
- Sediakan akun superadmin melalui seeder:
  - Email: `superadmin@admin.com`
  - Password awal: `behemoth140191`
- Role default adalah `super-admin` dan `admin`.
- Authorization menggunakan Spatie Laravel Permission. Permission diberikan langsung pada user.
- Sesi admin berakhir setelah 30 menit tanpa aktivitas.
- Zona waktu aplikasi adalah `Asia/Jakarta`.

Detail requirement Authentication dan Authorization berada di [authentication-authorization-requirements.md](authentication-authorization-requirements.md), dengan implementasi dijelaskan di [authentication-authorization-technical.md](authentication-authorization-technical.md).

## Riwayat perubahan

- 2026-11-25: Baseline requirement proyek dicatat dari arahan awal. Roadmap awal berisi fitur Authentication/Authorization, Admin Management, Product Management, Product Category Management, Cart Management, dan Orders Management.
- 2026-11-25: Product Category Management dimulai; draft requirements dibuat dan menunggu keputusan pengguna sebelum implementasi.
- 2026-11-26: Product Category Management selesai; roadmap berlanjut ke Cart Management.
- 2026-11-26: Draft requirements Cart Management dan dokumen handoff sesi dibuat untuk melanjutkan pekerjaan di chat baru.
- 2026-11-26: Keputusan Cart Management dilengkapi dan implementasi tahap awal dimulai.
- 2026-11-26: Cart Management tahap awal selesai; roadmap berlanjut ke Orders Management.
- 2026-11-26: Dokumen requirements dan technical Cart Management dilengkapi sesuai keputusan dan implementasi akhir tahap ini.
- 2026-11-26: Orders Management dimulai pada tahap pengumpulan requirement; implementasi menunggu keputusan checkout, status, stok, snapshot, pajak, pembayaran, dan operasi dashboard.
- 2026-11-26: Orders Management requirements difinalkan dan implementasi tahap awal diselesaikan.
- 2026-11-26: Orders Management UI pembatalan dirapikan memakai modal; fitur dinyatakan selesai oleh pengguna. Dokumentasi lintas fitur diselaraskan.
- 2026-11-30: Dashboard Features selesai dengan kartu ringkasan, daftar terbaru, grafik analitik, filter rentang waktu/status, dan dokumentasi teknis.
- 2026-11-30: Customer Management ditambahkan setelah Orders Management; mencakup data kontak customer untuk Cart/Orders, soft delete, permission, audit, dan dokumentasi teknis.
- 2026-11-30: Daftar customer diurutkan berdasarkan waktu pembuatan terbaru; detail customer dilengkapi tab Cart, Riwayat order, dan Audit. Riwayat order tetap mencakup order soft-deleted.
- 2026-11-30: Artisan command `dashboard:generate-sample-data` ditambahkan untuk menghasilkan data customer/cart/order sintetis bertanggal tanpa seeder; dataset Oktober 2026 dibuat untuk pengujian statistik dashboard.
- 2026-12-05: `dashboard:generate-sample-data` disederhanakan agar hanya membuat 10 customer dengan `created_at` acak dalam rentang hari ini sampai tiga bulan sebelumnya.
- 2026-12-05: Command sample order diubah namanya menjadi `dashboard:generate-orders-sample`; dokumentasi command dipindahkan ke dokumentasi teknis Orders.
- 2026-12-05: `dashboard:generate-orders-sample` menerima opsi jumlah order dan customer yang dilibatkan.
- 2026-12-05: Command `dashboard:generate-products-sample` ditambahkan untuk membuat produk aktif sintetis dengan stok awal tercatat pada stock movement.
- 2026-12-05: Command `dashboard:generate-product-categories-sample` ditambahkan; generator produk kini mensyaratkan kategori tersedia dan menautkan produk dengan aturan `ProductCategorySeeder`.
- 2026-12-05: Default rentang `created_at` pada `dashboard:generate-orders-sample` diubah menjadi acak dari dua bulan sebelum hari ini hingga hari ini; `--from` dan `--to` tetap dapat dioverride.
- 2026-12-05: `dashboard:generate-orders-sample` dapat dijalankan berulang kali; setiap eksekusi memakai batch tag UUID unik.
- 2026-11-30: Command tambahan untuk membuat 10 cart dan 10 order pada 5 customer existing ditambahkan guna memperkaya statistik Oktober 2026.
- 2026-12-01: Portal Documentation ditambahkan ke dashboard dengan kategori General dan kategori tiap fitur; session handoff dikecualikan dari menu dan seluruh dokumen diberi copyright Quraisenterprise.

---

© 2026 Quraisenterprise. All rights reserved.
