# Customer Management — Dokumentasi Teknis

Status: Selesai — dokumentasi implementasi

## Ringkasan

Modul customer menyediakan daftar/pencarian, detail, create/update, soft delete/restore, dan audit log. Detail memiliki tab Cart, Riwayat order, dan Audit. Customer adalah kontak dashboard, bukan user autentikasi. UI Blade mengikuti tema dark/night.

## Route dan authorization

Semua route berada di middleware `auth` dan `active.admin`, lalu memeriksa permission langsung pada user.

| Method | Path | Permission | Fungsi |
| --- | --- | --- | --- |
| GET | `/customers` | `customers.view` | Daftar, pencarian, filter data terhapus, pagination |
| GET | `/customers/create` | `customers.create` | Form customer baru |
| POST | `/customers` | `customers.create` | Simpan customer |
| GET | `/customers/audit` | `customers.view` | Audit log global |
| GET | `/customers/{customer}` | `customers.view` | Detail customer dengan tab Cart, Riwayat order, dan Audit (termasuk customer soft-deleted) |
| GET | `/customers/{customer}/edit` | `customers.update` | Form edit customer |
| PUT | `/customers/{customer}` | `customers.update` | Simpan perubahan |
| DELETE | `/customers/{customer}/destroy` | `customers.delete` | Soft delete tanpa menghapus cart/order |
| PATCH | `/customers/{customer}/restore` | `customers.restore` | Pulihkan customer |

`PermissionCatalog` mendaftarkan permission. `DatabaseSeeder` memberikan namespace `customers.*` langsung kepada super-admin. User lain perlu menerima permission individual dari Admin Management.

## Database dan validasi

Tabel `customers` dibuat pada migration Cart Management, dengan `name`, `email`, `phone_number`, timestamps, dan `deleted_at`. Migration `2026_11_30_110000_make_customer_email_unique.php` mengubah indeks email menjadi unique. Email yang sudah dipakai customer terhapus tetap tidak dapat digunakan kembali.

Tabel `customer_audits` menyimpan nullable `customer_id`, `customer_reference`, nullable actor, event, metadata JSON, dan timestamps. Referensi numerik tetap ada walau relasi customer/actor tidak tersedia. Penghapusan customer tidak menghapus cart; constraint cart memakai `restrictOnDelete`, dan aplikasi menggunakan soft delete.

Validasi form mewajibkan nama maksimal 255 karakter, email valid/unik, dan nomor telepon maksimal 32 karakter. Controller memakai PostgreSQL `ILIKE` untuk pencarian nama/email/telepon.

## Perilaku fitur

- Daftar memakai pagination 10 data, filter cakupan aktif/hanya terhapus/semua, dan urutan `created_at DESC, id DESC`.
- Detail memakai query parameter `tab` untuk tab Cart, Riwayat order, dan Audit. Setiap tab memiliki pagination tersendiri dan mempertahankan query string saat berpindah halaman.
- Riwayat order diambil dari `Customer::orders()` dengan `withTrashed()` agar transaksi yang di-soft-delete juga tampil. Tabel menampilkan nomor, waktu dibuat, status, dan total. Tautan detail hanya ditampilkan jika user memiliki `orders.view`; route detail order menerima order soft-deleted.
- Saat customer di-soft-delete, cart yang sudah ada tetap merujuk customer (relasi Cart menggunakan `withTrashed()`); form Cart hanya menawarkan customer yang belum dihapus.
- Order menyimpan snapshot customer saat checkout. Mengubah data master tidak mengubah snapshot transaksi.
- Restore tersedia pada detail data terhapus dan mengembalikan customer ke pilihan untuk cart baru.
- Seeder `CustomerSeeder` mengisi sepuluh customer contoh dengan email deterministik dan aman dijalankan ulang.

## Audit

`CustomerAuditLogger` mencatat `customer.created`, `customer.updated`, `customer.deleted`, dan `customer.restored`. Update hanya mencatat ketika nilai berubah. Metadata update menyimpan nilai sebelum/sesudah; event delete membawa snapshot kontak dan ID cart terkait. Audit global dapat dicari berdasarkan event, ID customer, nama, atau email.

## Data sintetis untuk statistik dashboard

Artisan command `dashboard:generate-sample-data` menghasilkan 10 customer secara default untuk pengujian statistik dashboard. Jumlahnya dapat diatur melalui opsi `--customers` (1–1000). `created_at` setiap customer diacak sepanjang rentang inklusif dari awal hari tiga bulan sebelum hari ini hingga akhir hari ini, mengikuti timezone aplikasi. Command bukan seeder dan tidak dimasukkan ke `DatabaseSeeder`.

```sh
php artisan dashboard:generate-sample-data
php artisan dashboard:generate-sample-data --customers=100
```

Email customer sintetis memakai format `dashstat-customer-12345@email.com` dengan kode angka 5 digit unik untuk tiap customer. Kode diperiksa agar tidak bentrok dengan email yang sudah tersimpan. Nama dibuat dari daftar lokal dan tidak bergantung pada Faker, yang biasanya tidak dipasang di production. Command tidak membuat cart/order dan tidak memerlukan produk aktif.

Command tambahan `dashboard:generate-customer-transactions` membuat tepat 10 cart dan 10 order untuk 5 customer aktif yang dipilih secara acak dari database. Secara default timestamp dibuat pada 20–30 Oktober 2026, dengan syarat customer sudah dibuat sebelum akhir rentang. Setiap customer menerima dua cart; semua cart berstatus inactive karena masing-masing mempunyai order. Status order dipilih acak dari `paid`, `processing`, dan `cancelled`. Command menulis audit sample untuk cart/order dan memberi tag unik pada metadata order agar pengulangan command tidak menggandakan data. Produk harus tersedia dan aktif; stok/stock movement tetap tidak berubah.

```sh
php artisan dashboard:generate-customer-transactions
```

## File utama

- `routes/web.php`
- `app/Http/Controllers/CustomerController.php`
- `app/Models/Customer.php`
- `app/Models/CustomerAudit.php`
- `app/Services/CustomerAuditLogger.php`
- `app/Console/Commands/GenerateDashboardSampleData.php`
- `app/Console/Commands/GenerateExistingCustomerTransactions.php`
- `app/Support/PermissionCatalog.php`
- `database/migrations/2026_11_30_100000_create_customer_audits_table.php`
- `database/migrations/2026_11_30_110000_make_customer_email_unique.php`
- `database/seeders/CustomerSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `resources/views/customers/`
- `docs/customer-management-requirements.md`
- `resources/views/layouts/admin.blade.php`

---

© 2026 Quraisenterprise. All rights reserved.
