# Cart Management — Requirements

Status: Selesai untuk lingkup Cart Management tahap ini. Integrasi checkout dan perubahan lifecycle final dibahas pada Orders Management.

## Tujuan dan cakupan

Cart adalah daftar produk untuk customer yang dibuat dan dikelola admin/super-admin melalui dashboard. Customer tidak mempunyai akun atau akses login. Lingkup fitur ini meliputi daftar cart, membuat cart sekaligus menambahkan produk awal, melihat detail dan perhitungan nilai, menambahkan produk ke cart aktif, mengubah quantity, menghapus item, menghapus cart permanen, serta melihat Audit Logs.

Cart tidak memproses pembayaran, membuat order, mereservasi stok, atau mengirim pembaruan real-time. Tombol Checkout pada detail cart disediakan sebagai placeholder nonaktif sampai Orders Management dibuat.

## Data customer

- Tabel `customers` menyimpan `name`, `email`, `phone_number`, `created_at`, `updated_at`, dan `deleted_at`.
- Customer menggunakan soft delete. Customer adalah data kontak/pemilik cart, bukan user autentikasi.
- Seeder membuat sepuluh customer contoh dengan nama dan nomor telepon acak. Email contoh deterministik agar seeding dapat dijalankan ulang tanpa membuat duplikat.
- Form Add to Cart hanya menawarkan customer yang belum dihapus. Cart lama tetap dapat menampilkan customer yang sudah di-soft-delete.

## Cart dan lifecycle

- Setiap cart terhubung ke satu customer dan memiliki status `active` atau `inactive`.
- Cart baru berstatus `active`. Alur Add to Cart membuat cart baru bersama produk pertama. Dari halaman detail, admin dapat menambahkan produk ke cart aktif yang sama.
- Cart `inactive` disediakan untuk menandai cart yang checkout-nya berhasil pada Orders Management. Cart Management belum mengubah status menjadi `inactive`.
- Checkout gagal pada desain alur mendatang berarti cart tidak dapat digunakan lagi; produk perlu dimasukkan ulang ke cart baru. Perilaku status untuk kasus ini dan transisi final akan ditinjau saat Orders Management.
- Tidak ada status `abandoned`, retensi otomatis, maupun penghapusan terjadwal.
- Penghapusan cart adalah hard delete dan turut menghapus semua baris `cart_items`. Audit Log penghapusan tetap disimpan.

## Item, stok, dan harga

- Satu produk hanya mempunyai satu baris pada setiap cart. Menambahkan produk yang sama akan menaikkan quantity pada baris tersebut.
- Quantity harus bilangan bulat positif. Saat item ditambahkan atau quantity dinaikkan, sistem memeriksa produk aktif, belum soft-delete, dan total quantity tidak melewati stok terkini. Pemeriksaan saat tambah item dilakukan dalam transaksi dengan row lock produk.
- Cart tidak mengurangi atau mengunci stok untuk cart lain. Bila stok berubah setelah item berada di cart, quantity dapat lebih tinggi dari stok baru; admin dapat menurunkan quantity atau menghapus item. Checkout wajib memvalidasi ulang stok pada Orders Management.
- Tombol `+` dan `−` di detail cart memperbarui tampilan quantity, subtotal item, subtotal cart, pajak, dan grand total langsung. Server menyimpan quantity melalui request PATCH dan memvalidasi kenaikannya. Jika server menolak perubahan, tampilan dikembalikan dan pesan kesalahan ditampilkan.
- Produk inactive atau soft-deleted yang telah ada tetap tampil pada detail cart dengan gaya hitam/teredup dan saran untuk menghapusnya. Quantity-nya tidak dapat diubah; item dapat dihapus dari cart.
- Produk tanpa kategori tetap dapat dimasukkan.
- Harga mengikuti `Product::effectivePrice()` terkini (harga promo bila tersedia, jika tidak harga reguler). Cart tidak menyimpan snapshot harga. Orders Management bertanggung jawab memvalidasi harga saat checkout dan menyimpan snapshot transaksi.

## Nilai cart dan pajak

Harga produk dianggap belum termasuk pajak. Detail cart menampilkan harga satuan, quantity, subtotal setiap produk, subtotal semua produk, pajak tambahan 11%, dan grand total (subtotal + pajak). Pajak dihitung dari subtotal dengan pembulatan ke rupiah terdekat. Tarif 11% berlaku sebagai default Cart tahap ini; aturan final transaksi dapat ditinjau pada Orders Management.

## Halaman dan akses

- Daftar cart menyediakan pencarian nama/email/nomor telepon customer, filter status, pagination, dan tautan ke Audit Logs.
- Form Add to Cart menyediakan customer selector yang dapat dicari dan detail customer terpilih, serta pilihan produk aktif yang memiliki stok.
- Detail cart menampilkan customer, status, waktu dibuat/diperbarui, daftar item, quantity, harga terkini, subtotal, pajak, grand total, tombol tambah item, tombol hapus item/cart, checkout placeholder, dan Audit Logs cart tersebut.
- Halaman Audit Logs global mendukung pencarian event, nomor cart, customer, dan produk. Audit juga dapat dilihat pada detail cart selama cart masih ada.
- Semua halaman mengikuti tema dark/night aplikasi.
- Semua route memakai autentikasi admin dashboard (`auth`, `active.admin`) dan permission Spatie yang diberikan langsung ke user. Tidak ada autentikasi customer.

## Permission

- `carts.view`: melihat daftar, detail, dan Audit Logs.
- `carts.create`: membuat cart dan menambahkan item.
- `carts.update`: mengubah quantity dan menghapus item.
- `carts.delete`: menghapus cart secara permanen.
- Super-admin menerima seluruh permission Cart melalui seeder.

## Audit Logs

Catat event berikut dengan timestamp, user pelaku, referensi cart, dan metadata yang relevan:

- `cart.created`: customer ID, nama, dan email.
- `cart.item_added`: produk, quantity sebelumnya, quantity yang ditambahkan, dan quantity sesudahnya.
- `cart.item_quantity_updated`: produk serta quantity sebelum dan sesudah.
- `cart.item_removed`: produk dan quantity yang dihapus.
- `cart.deleted`: customer dan snapshot seluruh item (produk dan quantity) sebelum hard delete.

Audit ditulis dalam transaksi bersama perubahan yang dicatat. Record audit tidak ikut terhapus saat cart dihapus; relasi `cart_id` menjadi null sementara `cart_reference` dan metadata tetap tersedia. Penghapusan customer/admin di masa depan juga tidak menghapus histori karena referensi actor nullable.

## Di luar lingkup saat ini

- Proses checkout/order, validasi akhir produk/stok/harga, pajak final, snapshot order, pembayaran, dan perubahan cart menjadi inactive.
- Aturan lifecycle cart setelah checkout gagal perlu difinalkan pada Orders Management.
- Broadcast Reverb/WebSocket, abandoned cart, retensi otomatis, dan pengelolaan customer sebagai akun.

## Riwayat perubahan

- 2026-11-26: Draft requirements dibuat untuk memulai Cart Management.
- 2026-11-26: Keputusan pemilik cart, data customer, lifecycle, operasi dashboard, aturan item/harga, pajak 11%, real-time, retensi, dan integrasi produk dicatat.
- 2026-11-26: Implementasi tahap awal selesai; detail cart mendapat tombol plus/minus dengan pembaruan nilai langsung.
- 2026-11-26: Audit Logs ditambahkan untuk perubahan cart/item dan tetap bertahan setelah cart dihapus permanen.
- 2026-11-26: Dokumen requirements dilengkapi dan diselaraskan dengan implementasi Cart Management.
