# Orders Management — Technical Documentation

Status: Selesai

## Arsitektur

Order hanya dapat dibuat melalui checkout cart aktif. Checkout menyimpan snapshot customer, item, harga efektif, pajak, dan total dalam IDR. Lifecycle order: `processing → paid` atau `processing → cancelled`. Paid adalah selesai. Pembatalan memulihkan stok dan final. Cart sukses checkout menjadi inactive; kegagalan checkout membatalkan seluruh transaksi, membiarkan cart active, dan menampilkan alasan kegagalan.

## Routes dan authorization

Seluruh route berada dalam middleware `auth` dan `active.admin`; permission Spatie diberikan langsung kepada user.

| Route | Method | Permission | Fungsi |
| --- | --- | --- | --- |
| `carts.checkout` | POST `/carts/{cart}/checkout` | `orders.create` | Checkout cart aktif |
| `orders.index` | GET `/orders` | `orders.view` | Cari/filter daftar |
| `orders.audit` | GET `/orders/audit` | `orders.view` | Audit global |
| `orders.show` | GET `/orders/{order}` | `orders.view` | Detail/snapshot/audit, termasuk order soft-deleted untuk riwayat customer |
| `orders.invoice` | GET `/orders/{order}/invoice` | `orders.view` | Invoice cetak |
| `orders.paid` | PATCH `/orders/{order}/paid` | `orders.update` | Catat pembayaran transfer |
| `orders.cancel` | PATCH `/orders/{order}/cancel` | `orders.cancel` | Batalkan dan pulihkan stok |

`DatabaseSeeder` memberikan semua permission `orders.*` ke super-admin. Permission catalog Orders terdiri dari `orders.view`, `orders.create`, `orders.update`, `orders.cancel`.

## Skema

Migration `2026_11_26_170000_create_orders_tables` membuat:

- `orders`: order number unik, relasi nullable ke cart/customer, snapshot customer, status, subtotal, tax rate/amount, grand total, currency, payment method/reference/paid_at, timestamps dan soft delete.
- `order_items`: relasi order, product nullable (`nullOnDelete`), snapshot product name/SKU, quantity, unit price, subtotal.
- `order_audits`: nullable relasi order, referensi order permanen, nullable actor, event, JSON metadata, timestamp. Audit tidak cascade ketika order dihapus.

Nomor memakai `ORD-YYYYMM-` dan ID order dengan padding enam digit. ID database menjamin unik lintas checkout paralel; angka berurutan global, bukan reset bulanan.

## Checkout dan stok

`OrderController::checkout` menjalankan `DB::transaction(..., 2)`. Transaksi mengunci cart, item cart, lalu seluruh produk terurut ID menggunakan `lockForUpdate`. Status aktif cart, item tidak kosong, status/soft-delete produk, stok, dan harga efektif dicek ketika lock dimiliki. Harga promo digunakan jika tersedia. Satu order `processing` serta seluruh snapshot item dibuat, nomor order ditetapkan, stok dikurangi memakai `ProductStockService::decreaseForOrderItem`, audit ditulis, lalu cart menjadi inactive.

Semua operasi berada di transaksi yang sama, termasuk nested transaction ProductStockService. Error validasi menampilkan sebabnya ke detail cart. Error lain dibatalkan seluruhnya dan menampilkan pesan umum. Mekanisme locking serial dengan update produk/stok yang juga mengambil lock baris produk. Operasi edit item cart juga mengunci cart lebih dahulu, lalu item/produk, agar tidak balapan dengan checkout.

Pajak dihitung `round(subtotal * 11%)` setara integer: `intdiv(subtotal * 11 + 50, 100)`. Grand total adalah subtotal plus pajak.

## Paid dan cancellation

Set As Paid mewajibkan referensi transfer. Dalam transaksi, order dikunci dan hanya `processing` yang dapat berubah; status menjadi `paid`, payment reference disimpan, dan `paid_at` memakai waktu aplikasi. Cancel juga mengunci order, item, serta produk terurut ID. Hanya status `processing` dapat dibatalkan. Setiap item memanggil `restoreForCancelledOrderItem`, status menjadi cancelled, dan audit dicatat atomik. Order terminal tidak dapat dibuka kembali.

`ProductStockService` menerima actor opsional untuk kedua operasi order, sehingga stock movement dan audit produk memiliki actor admin yang sesuai. Stock movement menggunakan source `order_item`/`order_item_cancelled` dan source ID item untuk idempotensi.

## Daftar, invoice, dan audit

Daftar order mencari nomor/nama/email/telepon customer, memfilter status dan tanggal dari/sampai, dan menampilkan 15 baris per halaman. Detail menampilkan snapshot immutable dan action yang tersedia sesuai status/permission. Tombol Batalkan order berada di samping Kembali dan Invoice, lalu membuka modal berisi alasan opsional. Invoice HTML menampilkan customer, nomor/tanggal/status, item, pajak, total, dan pembayaran; tombol browser print dapat menyimpan sebagai PDF.

Audit `order.created`, `order.paid`, dan `order.cancelled` menyimpan actor, referensi nomor order, timestamp, status transisi, snapshot item/total, dan detail pembayaran bila relevan. Alasan pembatalan opsional (maksimal 2.000 karakter) disimpan di metadata event `order.cancelled`. Audit global mencari event, nomor order, maupun metadata JSON. Audit stock terpisah tetap tersedia melalui Product Audit.

Customer detail menampilkan riwayat order berdasarkan `customer_id`, termasuk order soft-deleted. Route `orders.show` memakai route binding `withTrashed()` agar tautan detail dari riwayat tetap dapat dibuka; akses tetap memerlukan `orders.view`.

## Generate sample orders

Command `dashboard:generate-orders-sample` membuat data transaksi sintetis untuk statistik. Setiap order memiliki satu cart. Order dibagi sedekat mungkin merata ke customer terpilih, dan setiap customer menerima minimal satu order. Status order dipilih secara acak dari `paid`, `processing`, dan `cancelled`. Produk aktif harus tersedia. Command menulis audit sample, tidak mengubah stok/stock movement, dan dapat dijalankan berulang kali. Setiap eksekusi mendapat batch tag UUID yang berbeda dan ditampilkan pada output command; setiap eksekusi akan menambahkan data baru.

| Opsi | Default | Fungsi dan aturan |
| --- | --- | --- |
| `--orders` | `10` | Jumlah order dan cart yang dibuat; bilangan bulat 1–1000. Jika opsi ini diisi, `--customers` juga wajib diisi. |
| `--customers` | `5` | Jumlah customer aktif yang dipilih acak; bilangan bulat 1–1000 dan tidak boleh lebih besar dari jumlah order. |
| `--from` | Awal hari dua bulan sebelum hari ini | Tanggal awal `created_at`, inklusif, format `YYYY-MM-DD`. |
| `--to` | Hari ini | Tanggal akhir `created_at`, inklusif, format `YYYY-MM-DD`. Harus sama dengan atau setelah `--from`. Customer yang dipilih harus sudah dibuat paling lambat pada akhir tanggal ini. |

Tanpa `--from` dan `--to`, command mengacak waktu pembuatan cart/order dari awal hari dua bulan sebelum hari ini hingga akhir hari ini (timezone aplikasi). Jumlah default tetap 10 order untuk 5 customer. Opsi tanggal dapat digunakan sendiri atau bersama opsi jumlah; jika hanya satu batas diberikan, batas lainnya tetap memakai default dinamisnya.

```sh
php artisan dashboard:generate-orders-sample
php artisan dashboard:generate-orders-sample --orders=20 --customers=8
php artisan dashboard:generate-orders-sample --from=2026-11-01 --to=2026-11-15
php artisan dashboard:generate-orders-sample --orders=20 --customers=8 --from=2026-11-01 --to=2026-11-15
```

## File utama

- Routes: `routes/web.php`
- Controller: `app/Http/Controllers/OrderController.php`
- Model: `app/Models/Order.php`, `OrderItem.php`, `OrderAudit.php`
- Service: `app/Services/OrderAuditLogger.php`, `ProductStockService.php`
- Permission/seeder: `app/Support/PermissionCatalog.php`, `database/seeders/DatabaseSeeder.php`
- Migration: `database/migrations/2026_11_26_170000_create_orders_tables.php`
- Sample data command: `app/Console/Commands/GenerateOrdersSample.php`
- Views: `resources/views/orders/`, `resources/views/carts/show.blade.php`, `resources/views/layouts/admin.blade.php`
- Requirements: `docs/orders-management-requirements.md`

## Setup dan batasan

Jalankan `php artisan migrate` dan `php artisan db:seed` pada environment baru untuk menyiapkan skema dan permission Orders. Tidak ada payment gateway, export CSV, edit snapshot, UI penghapusan, atau broadcast Reverb dalam lingkup selesai ini. Test suite tidak dijalankan.

---

© 2026 Quraisenterprise. All rights reserved.
