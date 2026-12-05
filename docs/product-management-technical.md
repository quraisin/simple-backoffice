# Product Management — Dokumentasi Teknis

Status: Selesai — dokumentasi implementasi final

## Ringkasan

Product Management menyediakan daftar, detail, create/update, soft delete/restore, status aktif/nonaktif, duplikasi, CSV import/export, gambar produk, penyesuaian stok, audit log, dan permission langsung pada user. UI memakai Blade server-rendered dengan layout dark/night.

Relasi many-to-many dengan Product Category Management tersedia; kategori tetap opsional dan dikelola melalui searchable tag multi-select pada form create/update produk jika user memiliki permission kategori. Detailnya ada di [dokumentasi teknis Product Category Management](product-category-management-technical.md). Pajak 11% belum dihitung atau disimpan pada Product Management; penerapannya diputuskan pada tahap Cart/Orders.

## Route dan authorization

Semua route berada di bawah middleware `auth` dan `active.admin`, lalu memakai permission Spatie langsung pada user.

| Method | Path | Permission | Fungsi |
| --- | --- | --- | --- |
| GET | `/products` | `products.view` | Daftar, pencarian, filter, pagination |
| GET | `/products/create` | `products.create` | Form produk baru |
| POST | `/products` | `products.create` | Simpan produk |
| GET | `/products/audit` | `products.view` | Audit log seluruh produk |
| GET | `/products/export` | `products.export` | Unduh CSV produk aktif/nonaktif yang belum soft-deleted |
| POST | `/products/import` | `products.import` | Import CSV, validasi per baris |
| GET | `/products/{product}` | `products.view` | Detail produk, termasuk produk soft-deleted |
| GET | `/products/{product}/edit` | `products.update` | Form edit produk |
| PUT | `/products/{product}` | `products.update` | Simpan perubahan |
| PATCH | `/products/{product}/status` | `products.update` | Aktifkan/nonaktifkan tanpa modal atau alasan |
| POST | `/products/{product}/stock` | `products.stock-adjust` | Penyesuaian stok manual |
| POST | `/products/{product}/duplicate` | `products.create` | Duplikasi data dan gambar; SKU baru, stok 0, status nonaktif |
| DELETE | `/products/{product}/destroy` | `products.delete` | Soft delete tanpa konfirmasi/alasan |
| PATCH | `/products/{product}/restore` | `products.update` | Pulihkan produk soft-deleted |

Super-admin menerima semua permission `products.*` secara langsung melalui `DatabaseSeeder`. Role lain tidak mewarisi permission; super-admin harus memberikan permission langsung dari Admin Management. Untuk database yang sudah pernah di-seed, jalankan kembali `php artisan db:seed` agar permission tambahan `products.import`, `products.export`, dan `products.stock-adjust` diberikan.

## Database

Migration `2026_11_25_130000_create_products_and_related_tables.php` membuat empat tabel:

- `products`: SKU, nama, slug, deskripsi, harga IDR integer, harga promo nullable, stok integer, status, timestamps, dan `deleted_at`. Nama, SKU, dan slug memiliki unique constraint.
- `product_images`: path pada public disk, role `primary`/`gallery`, dan urutan. Validasi aplikasi membatasi satu gambar utama dan maksimal tiga gambar galeri.
- `product_stock_movements`: product, actor, tipe masuk/keluar, quantity, saldo sebelum/sesudah, sumber, catatan, dan timestamps. Sumber eksternal memiliki unique key per produk agar pemrosesan order dapat idempotent.
- `product_audits`: product, actor, event, metadata JSON, dan timestamps. Tidak ada kolom alasan karena requirement tidak memerlukan alasan.

Kategori dan pajak tidak disimpan pada skema ini. Harga maksimum IDR 1.000.000.000 dan promo harus lebih rendah dari harga normal divalidasi pada request.

Jalankan migration dan seeder:

```sh
php artisan migrate --seed
```

Untuk menampilkan gambar dari public disk, siapkan symlink storage bila belum ada:

```sh
php artisan storage:link
```

## SKU, slug, status, dan operasi katalog

- SKU otomatis berbentuk `PRD-` + ID produk dengan padding minimum enam digit, contohnya `PRD-000001`. SKU manual yang unik tetap dapat diinput/import.
- Slug dibuat dari nama jika tidak diberikan, lalu diberi suffix bila sudah dipakai.
- Produk baru default `inactive`, status hanya `active` atau `inactive`.
- Stok awal saat create adalah 0. Stok awal pada CSV dicatat sebagai pergerakan masuk.
- Duplikasi menyalin detail dan referensi gambar, tetapi membuat SKU baru, nama/slug unik, status `inactive`, dan stok 0.
- Duplikasi juga menyalin relasi kategori aktif.
- Delete adalah soft delete. Gambar dan riwayat tidak dihapus. Detail produk tetap dapat dibuka dan produk dapat dipulihkan.

## Daftar dan CSV

- Daftar memakai pagination 10 baris, pencarian nama/status, filter aktif/nonaktif/semua, serta filter cakupan data: tidak terhapus, hanya terhapus, atau semua termasuk terhapus.
- Kolom daftar: nama, SKU, stok, harga, harga promo, status, dan aksi detail.
- Duplikasi membuat record produk baru untuk mempercepat pembuatan produk serupa. Deskripsi, harga, harga promo, dan referensi file gambar disalin; nama/slug dibuat unik, SKU baru dibuat dari ID, status `inactive`, dan stok `0`. Ini bukan relasi varian.
- CSV wajib memiliki header `name,price`. Header opsional: `sku,slug,description,promo_price,stock,status`.
- CSV import tidak menerima gambar atau kategori. Baris invalid dilewati dan dilaporkan, baris valid tetap diproses.
- Export berisi produk yang belum soft-deleted. Field: SKU, nama, slug, deskripsi, harga, harga promo, stok, status.

## Gambar produk

- File disimpan di `storage/app/public/products`.
- URL gambar pada halaman memakai path `public/storage` melalui `asset()` agar mengikuti host aplikasi yang sedang dibuka, meskipun `APP_URL` pada environment lokal menunjuk ke host lain.
- Gambar utama wajib saat create; saat edit dapat diganti.
- Galeri menerima maksimal tiga gambar; gambar lama dapat dipilih untuk dihapus dari relasi produk.
- Pada halaman detail, gambar utama dan thumbnail galeri membuka modal lightbox. Kontrol sebelumnya/berikutnya, indikator posisi, tombol Escape, panah kiri/kanan, dan klik backdrop didukung.
- Format WEBP/JPG/JPEG/PNG, maksimum 500 KB, rasio 1:1, minimum 500×500 piksel.
- Menghapus/mengganti gambar menghapus relasi database, tetapi file lama tidak langsung dihapus dari disk. Soft delete tidak menghapus media.

## Data contoh

Seeder opsional `SampleProductSeeder` membuat atau memperbarui sepuluh produk demo dengan SKU `SAMPLE-PRD-001` sampai `SAMPLE-PRD-010`. Status aktif/nonaktif dipilih secara acak, setiap produk mendapat satu gambar utama dan satu gambar galeri yang diunduh dari Unsplash ke `storage/app/public/products/samples`, dan stok awal dicatat sebagai stock movement. Seeder dapat dijalankan ulang tanpa menggandakan produk atau gambar:

```sh
php artisan db:seed --class='Database\\Seeders\\SampleProductSeeder'
```

Untuk membuat data produk baru dengan jumlah yang dapat ditentukan, gunakan command `dashboard:generate-products-sample`. Pastikan kategori produk sudah ada lebih dahulu; jika belum, jalankan `dashboard:generate-product-categories-sample`. Jika tidak ada kategori aktif, command produk berhenti dan menampilkan instruksi tersebut. Secara default command membuat 10 produk; opsi `--products` menerima jumlah 1–1000. Produk dibuat dengan status aktif, SKU `SAMPLE-PRD-` dan kode angka unik, harga dan promo acak, serta stok awal 8–60 yang dicatat melalui `ProductStockService` sebagai stock movement. Relasi kategori memakai aturan `ProductCategorySeeder`: dua kategori dipilih berdasarkan urutan product dan kategori, lalu ditambahkan tanpa melepas relasi yang ada. Command tidak memerlukan Faker atau akses jaringan, dan tidak membuat gambar.

```sh
php artisan dashboard:generate-product-categories-sample
php artisan dashboard:generate-products-sample
php artisan dashboard:generate-products-sample --products=25
```

## Stok dan integrasi Orders

`ProductStockService` mengubah stok dalam transaksi dengan `lockForUpdate`, menolak saldo negatif, menyimpan movement, dan membuat audit event. Penyesuaian manual dilakukan dari halaman detail: pilih stok masuk atau keluar, masukkan jumlah positif, isi catatan secara opsional, lalu simpan. Movement merekam saldo sebelum/sesudah, pelaku, waktu, dan sumber.

Service menyediakan kontrak untuk fitur Orders berikutnya:

- `decreaseForOrderItem($product, $quantity, $orderItemId)` mengurangi stok dan menolak produk inactive/soft-deleted.
- `restoreForCancelledOrderItem($product, $quantity, $orderItemId)` mengembalikan stok; sumber cancellation idempotent.

Cart/Orders terintegrasi. Item cart lama dapat menampilkan produk inactive/soft-deleted, tetapi checkout menolak produk tersebut. Order menyimpan snapshot produk; relasi produk order menggunakan `withTrashed()` dan product ID menjadi nullable bila produk dihapus permanen.

## Audit

Audit mencatat event `product.created`, `product.updated`, `product.price_updated`, `product.status_updated`, `product.stock_in`, `product.stock_out`, `product.duplicated`, `product.deleted`, dan `product.restored`. Metadata menyimpan nilai sebelum/sesudah atau detail operasi yang relevan. Tidak ada konfirmasi atau alasan untuk tindakan produk.

Audit dapat dilihat di halaman detail produk atau `/products/audit`.

## File utama

- `routes/web.php`
- `app/Http/Controllers/ProductController.php`
- `app/Models/Product.php`
- `app/Models/ProductImage.php`
- `app/Models/ProductStockMovement.php`
- `app/Models/ProductAudit.php`
- `app/Services/ProductAuditLogger.php`
- `app/Services/ProductStockService.php`
- `app/Support/PermissionCatalog.php`
- `database/migrations/2026_11_25_130000_create_products_and_related_tables.php`
- `database/seeders/DatabaseSeeder.php`
- `database/seeders/SampleProductSeeder.php`
- `app/Console/Commands/GenerateProductsSample.php`
- `resources/views/products/`
- `resources/views/layouts/admin.blade.php`

---

© 2026 Quraisenterprise. All rights reserved.
