# Cart Management — Technical Documentation

Status: Selesai untuk lingkup tahap ini

## Arsitektur dan cakupan

Cart dikelola dari dashboard oleh admin yang telah login. Customer adalah record kontak, bukan akun yang dapat login. Cart dibuat bersama item awal melalui Add to Cart. Admin dapat mencari cart, melihat rincian dan nilai, menambah item, mengubah quantity, menghapus item/cart, serta melihat Audit Logs.

Proses checkout terintegrasi dengan Orders Management. Tombol Checkout hanya aktif untuk cart active dan user dengan permission `orders.create`. Checkout sukses membuat order dan menandai cart inactive; kegagalan mempertahankan cart active.

## Route dan authorization

Semua route berada pada grup middleware `auth` dan `active.admin` di `routes/web.php`, kemudian dilindungi permission Spatie berikut. Permission diberikan langsung pada user; `DatabaseSeeder` memberikan semua permission Cart kepada super-admin.

| Route name | Method/path | Permission | Fungsi |
| --- | --- | --- | --- |
| `carts.index` | GET `/carts` | `carts.view` | Daftar, pencarian customer, filter status, pagination |
| `carts.audit` | GET `/carts/audit` | `carts.view` | Audit global dengan pencarian |
| `carts.create` | GET `/carts/create` | `carts.create` | Form customer dan produk untuk cart baru |
| `carts.store` | POST `/carts` | `carts.create` | Membuat cart dan menambah produk awal |
| `carts.show` | GET `/carts/{cart}` | `carts.view` | Detail, subtotal, pajak, grand total, riwayat audit |
| `carts.items.create` | GET `/carts/{cart}/items/create` | `carts.create` | Form menambah produk pada cart aktif |
| `carts.items.store` | POST `/carts/{cart}/items` | `carts.create` | Menambah produk atau quantity pada baris yang ada |
| `carts.items.update` | PATCH `/carts/{cart}/items/{item}` | `carts.update` | Mengubah quantity dengan validasi stok dan audit |
| `carts.items.destroy` | DELETE `/carts/{cart}/items/{item}` | `carts.update` | Menghapus item dan mencatat audit |
| `carts.destroy` | DELETE `/carts/{cart}` | `carts.delete` | Mencatat snapshot lalu hard delete cart/item |

`PermissionCatalog` mendefinisikan `carts.view`, `carts.create`, `carts.update`, dan `carts.delete`. User lain memperoleh permission secara individual dari Admin Management. Tidak ada route atau permission untuk customer.

## Skema database

Migration `2026_11_26_150000_create_carts_tables` membuat:

- `customers`: `name`, `email`, `phone_number`, timestamps, `deleted_at`. Migration Customer Management `2026_11_30_110000_make_customer_email_unique.php` mengubah indeks email menjadi unique, termasuk customer soft-deleted.
- `carts`: `customer_id`, `status` (`active` default, atau `inactive`), timestamps. Foreign key customer memakai `restrictOnDelete`; customer cart yang ada tidak dapat dihapus permanen selama masih direferensikan, tetapi soft delete customer diperbolehkan.
- `cart_items`: `cart_id`, `product_id`, unsigned integer `quantity`, timestamps. Constraint unik `(cart_id, product_id)` mencegah duplikasi. Cart menghapus item dengan cascade; hard delete produk ditolak selama masih direferensikan.

Migration `2026_11_26_160000_create_cart_audits_table` membuat:

- `cart_audits`: nullable `cart_id`, `cart_reference` permanen, nullable `actor_user_id`, `event`, metadata JSON, timestamps.
- Foreign key `cart_id` dan actor memakai `nullOnDelete`. Record audit tidak cascade; saat cart dihapus, `cart_id` menjadi null dan `cart_reference` tetap menyimpan ID asal.
- Indeks disediakan untuk event, referensi cart, waktu, dan actor.

Cart dan item tidak menyimpan harga. `cart_items` hanya menyimpan identitas produk dan quantity. Nama customer/produk pada event audit disimpan dalam metadata sebagai snapshot untuk menjaga konteks historis.

## Alur aplikasi

### Membuat cart

Form `carts.create` memuat customer yang belum soft-delete dan produk berstatus active dengan stok lebih dari nol. Customer selector dapat dicari; setelah dipilih, nama, email, dan nomor telepon ditampilkan. POST `carts.store` memvalidasi customer, produk, dan quantity, lalu dalam satu transaksi membuat cart, mencatat `cart.created`, menambahkan item, dan mencatat `cart.item_added`. Kegagalan validasi atau pencatatan akan membatalkan seluruh transaksi.

### Menambah item

POST `carts.items.store` hanya menerima cart active. Produk dimuat dengan `lockForUpdate`; produk yang tidak ada atau tidak active ditolak. Sistem mengunci baris item bila sudah ada, menjumlahkan quantity, lalu menolak bila total lebih besar dari stok terkini. Item existing diperbarui; item baru dibuat. Constraint unik database menjadi perlindungan tambahan. Cart tidak mengurangi stok.

### Mengubah quantity langsung

Detail cart menyediakan tombol `+` dan `−`. JavaScript melakukan pembaruan tampilan secara optimistik, menghitung ulang subtotal baris, subtotal keseluruhan, pajak, dan grand total sebelum request selesai, lalu mengirim PATCH `carts.items.update` dengan CSRF token. Server memastikan item termasuk cart tersebut, cart active, quantity integer positif, dan produk masih active/belum soft-delete. Kenaikan yang melewati stok ditolak; penurunan tetap diizinkan agar admin dapat mengurangi quantity setelah stok produk turun. Jika server menolak, browser mengembalikan nilai dan total sebelumnya serta menampilkan pesan.

Perubahan quantity, `cart->touch()`, dan event audit dilakukan dalam transaksi. Tombol plus/minus tidak ditampilkan sebagai kontrol aktif tanpa permission `carts.update`.

### Menghapus item dan cart

DELETE `carts.items.destroy` memastikan item bagian dari cart dan cart active. Audit `cart.item_removed` mencatat produk dan quantity sebelum item dihapus. DELETE `carts.destroy` dalam satu transaksi menyimpan customer serta snapshot semua item ke event `cart.deleted`, kemudian hard delete cart; item terhapus oleh cascade. Baris audit tetap tersedia dan dapat dicari di halaman Audit Logs global.

## Harga, pajak, dan tampilan

- Harga satuan saat ini diambil dari `Product::effectivePrice()` pada saat detail dirender; harga promo dipakai bila ada. Tidak ada snapshot harga pada cart.
- Subtotal baris = harga efektif terkini × quantity. Subtotal cart adalah jumlah semua subtotal baris.
- Pajak = 11% subtotal, dibulatkan ke rupiah terdekat (`intdiv(subtotal * 11 + 50, 100)`). Grand total = subtotal + pajak.
- Produk inactive/soft-deleted tetap dimuat melalui relasi `withTrashed`, ditampilkan redup/hitam, dan diberi saran hapus. Quantity-nya tidak dapat diubah; penghapusan item tersedia.
- Search cart memakai pencocokan PostgreSQL `ILIKE` pada nama/email/nomor telepon customer. Daftar cart dan audit global masing-masing memakai 10 dan 20 baris per halaman; riwayat audit detail memakai 10 baris.
- Navigasi dan halaman memakai layout dark/night aplikasi. Link Cart ditampilkan bila user memiliki `carts.view`; link Audit Logs berada di daftar Cart dan detail cart.

## Audit event

`CartAuditLogger` membuat event dengan actor dari user yang sedang login:

| Event | Kondisi | Data metadata utama |
| --- | --- | --- |
| `cart.created` | Cart baru dibuat | customer ID, nama, email |
| `cart.item_added` | Item baru/quantity bertambah | product ID/nama, quantity sebelum, jumlah ditambah, quantity akhir |
| `cart.item_quantity_updated` | PATCH quantity berhasil | product ID/nama, quantity sebelum/sesudah |
| `cart.item_removed` | Item dihapus | product ID/nama dan quantity |
| `cart.deleted` | Sebelum cart di-hard-delete | customer ID/nama/email dan snapshot seluruh produk/quantity |

Semua event perubahan ditulis pada transaksi perubahan terkait. Audit global dapat dicari berdasarkan event, cart ID, nama customer, atau nama produk menggunakan metadata JSON PostgreSQL. Riwayat cart yang masih ada ditampilkan pada halaman detail; riwayat cart yang telah dihapus tetap terlihat pada halaman global dengan penanda bahwa cart sudah dihapus. Jika user pelaku dihapus permanen, actor menjadi null dan event tetap ada.

Operasi cart yang gagal tidak menghasilkan event audit karena perubahan terkait dibatalkan/tidak dilakukan. Event checkout dan status order dicatat pada Order Audit Logs.

## Seeder dan setup database

`CustomerSeeder` membuat/memperbarui sepuluh customer. Email menggunakan `customer1@example.test` sampai `customer10@example.test` sebagai kunci idempotensi; nama dan nomor telepon dibuat acak setiap kali seeder berjalan. Pengelolaan data customer tersedia di [Customer Management](customer-management-technical.md). `DatabaseSeeder` memanggil `CustomerSeeder`, memastikan katalog permission tersedia, dan memberikan permission Cart kepada super-admin.

Kedua migration Cart dan Audit sudah diterapkan pada PostgreSQL lokal dan seeder customer sudah dijalankan.

## File implementasi utama

- Route: `routes/web.php`
- Controller: `app/Http/Controllers/CartController.php`
- Model: `app/Models/Cart.php`, `CartItem.php`, `Customer.php`, `CartAudit.php`
- Audit service: `app/Services/CartAuditLogger.php`
- Permission: `app/Support/PermissionCatalog.php`; seeding: `database/seeders/DatabaseSeeder.php`
- Migration: `database/migrations/2026_11_26_150000_create_carts_tables.php`, `2026_11_26_160000_create_cart_audits_table.php`
- Customer seeder: `database/seeders/CustomerSeeder.php`
- Views: `resources/views/carts/index.blade.php`, `add-items.blade.php`, `show.blade.php`, `audit.blade.php`
- Layout/navigation: `resources/views/layouts/admin.blade.php`
- Requirements: `docs/cart-management-requirements.md`

## Integrasi Orders

`OrderController::checkout` mengunci baris cart. Operasi tambah/hapus item dan update quantity juga mengunci cart sebelum item/produk, sehingga mutasi cart tidak berjalan bersamaan dengan checkout. Order membuat snapshot yang immutable; cart tidak menyimpan snapshot harga dan tetap menampilkan harga produk berjalan.

---

© 2026 Quraisenterprise. All rights reserved.
