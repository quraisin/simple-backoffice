# Product Category Management — Dokumentasi Teknis

Status: Selesai — dokumentasi implementasi final

## Ringkasan

Modul kategori menyediakan daftar/pencarian, detail, create/update, parent-child satu tingkat, soft delete/restore, relasi many-to-many dengan produk, audit log, dan seeder 12 kategori. UI memakai Blade dan layout dark/night.

## Route dan authorization

Semua route memerlukan `auth` dan `active.admin`, lalu permission Spatie yang diberikan langsung kepada user.

| Method | Path | Permission | Fungsi |
| --- | --- | --- | --- |
| GET | `/product-categories` | `product-categories.view` | Daftar, pencarian, filter data terhapus, pagination |
| GET | `/product-categories/create` | `product-categories.create` | Form kategori |
| POST | `/product-categories` | `product-categories.create` | Simpan kategori |
| GET | `/product-categories/audit` | `product-categories.view` | Audit log global |
| GET | `/product-categories/{productCategory}` | `product-categories.view` | Detail, child, produk terkait, dan audit |
| GET | `/product-categories/{productCategory}/edit` | `product-categories.update` | Form ubah kategori |
| PUT | `/product-categories/{productCategory}` | `product-categories.update` | Simpan perubahan kategori |
| DELETE | `/product-categories/{productCategory}/destroy` | `product-categories.delete` | Soft delete dan melepas relasi |
| PATCH | `/product-categories/{productCategory}/restore` | `product-categories.restore` | Pulihkan kategori tanpa relasi lama |

Super-admin mendapat seluruh permission `product-categories.*` secara langsung melalui `DatabaseSeeder`. Untuk database yang sudah ada, jalankan kembali `php artisan db:seed --class='Database\\Seeders\\DatabaseSeeder'` agar permission restore juga tersedia.

## Data dan relasi

Migration `2026_11_26_140000_create_product_categories_tables.php` membuat:

- `product_categories`: nama unik, slug unik, nullable `parent_id`, timestamps, dan `deleted_at`. Tidak ada field status atau deskripsi.
- `product_category`: pivot many-to-many dengan unique primary key `product_id` dan `product_category_id`.
- `product_category_audits`: kategori, actor, event, metadata JSON, dan timestamps.

Kategori dapat menjadi root atau child. Parent harus root; kategori child tidak boleh menjadi parent bagi kategori lain. Kategori yang sudah memiliki child tetap menjadi root dan tidak dapat dipindahkan menjadi child. Validasi hierarki diterapkan di controller.

### Validasi field

- `name`: wajib, teks maksimal 255 karakter, unik.
- `slug`: opsional saat dikirim; input dinormalisasi dengan `Str::slug`, dan jika kosong dibuat dari nama. Slug final wajib unik.
- `parent_id`: nullable; jika diisi harus menunjuk ke kategori root aktif. Kategori tidak dapat menjadi parent bagi dirinya sendiri.
- Tidak ada field status atau deskripsi kategori.

## Pengelolaan kategori

- Slug dihasilkan dari nama jika kosong; slug yang diberikan sendiri dinormalisasi. Nama dan slug harus unik, termasuk terhadap kategori soft-deleted karena unique constraint tetap berlaku.
- Daftar memakai pagination 10 data, pencarian nama/slug, serta cakupan data kategori tersedia, hanya terhapus, dan semua.
- Detail menampilkan parent/child, produk terkait, serta audit kategori.
- Saat kategori dihapus, kategori di-soft-delete dan seluruh pivot produk dilepas. Jika kategori merupakan child, relasi parent-nya dihapus. Jika kategori parent, relasi parent dilepas dari semua child, termasuk child yang sudah soft-deleted, sehingga child menjadi root.
- Restore hanya memulihkan kategori; relasi produk dan parent-child yang telah dilepas tidak dipulihkan.
- Penghapusan dan pemulihan tidak memerlukan alasan. Penghapusan memakai dialog konfirmasi browser.

## Integrasi Product Management

- Relasi kategori dipilih melalui searchable tag multi-select yang menampilkan kategori parent/child, chip untuk pilihan aktif, pencarian/filter opsi, dan tombol remove. Produk boleh tidak memiliki kategori atau memilih beberapa kategori. Native multiple select tetap menjadi fallback tanpa JavaScript dan sumber nilai form.
- Form hanya menampilkan relasi bila user memiliki `product-categories.view`. User tanpa permission tersebut tetap dapat mengubah field produk lain dan relasi yang ada tidak diubah.
- Perubahan kategori dicatat dalam audit produk sebagai `product.categories_updated` dan audit kategori sebagai `product-category.products_updated`.
- Duplikasi produk juga menyalin relasi kategori aktif.
- Penghapusan kategori melepas relasi produk; detail kategori menampilkan produk aktif yang masih terkait.
- Komponen tag multi-select menggunakan JavaScript tanpa library eksternal. Ia mendukung pencarian, pilihan beberapa kategori, chip remove, tombol panah/Enter/Escape, dan menyinkronkan pilihan dengan native `<select multiple>` sebagai sumber form serta fallback jika JavaScript tidak tersedia.

## Audit

`ProductCategoryAuditLogger` menulis event `product-category.created`, `product-category.updated`, `product-category.parent_updated`, `product-category.deleted`, `product-category.restored`, dan `product-category.products_updated` tanpa meminta alasan. Metadata mencatat snapshot perubahan, ID produk yang dilepas/ditautkan, atau perubahan parent. Ketika parent dihapus, perubahan parent pada child juga dicatat. Audit global tersedia di `/product-categories/audit` dan audit kategori ditampilkan di detail.

## Seeder

`ProductCategorySeeder` membuat 12 kategori:

| Parent | Child |
| --- | --- |
| Electronics | Audio, Photography, Computer Accessories |
| Fashion | Clothing, Footwear, Bags |
| Home & Lifestyle | Kitchen, Personal Care, Travel |

Seeder menautkan setiap produk yang ada (termasuk soft-deleted) ke sedikitnya 2 kategori, menggunakan `syncWithoutDetaching` agar aman dijalankan ulang tanpa menghapus relasi tambahan.

Command `dashboard:generate-product-categories-sample` menjalankan seeder ini agar sample category dapat dibuat dari Artisan tanpa memanggil `db:seed` secara langsung. Command membuat atau memulihkan 12 kategori sample dan menerapkan aturan relasi seeder ke produk yang sudah ada.

```sh
php artisan migrate
php artisan db:seed --class='Database\\Seeders\\DatabaseSeeder'
php artisan dashboard:generate-product-categories-sample
```

## File utama

- `routes/web.php`
- `app/Http/Controllers/ProductCategoryController.php`
- `app/Models/ProductCategory.php`
- `app/Models/ProductCategoryAudit.php`
- `app/Services/ProductCategoryAuditLogger.php`
- `database/migrations/2026_11_26_140000_create_product_categories_tables.php`
- `database/seeders/ProductCategorySeeder.php`
- `app/Console/Commands/GenerateProductCategoriesSample.php`
- `database/seeders/DatabaseSeeder.php`
- `app/Support/PermissionCatalog.php`
- `app/Http/Controllers/ProductController.php`
- `app/Models/Product.php`
- `resources/views/product-categories/`
- `resources/views/products/form.blade.php`
- `resources/views/products/show.blade.php`

---

© 2026 Quraisenterprise. All rights reserved.
