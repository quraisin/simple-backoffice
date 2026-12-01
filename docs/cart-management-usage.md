# Cart Management — Panduan Penggunaan

Cart adalah daftar produk untuk seorang customer yang disiapkan admin. Customer bukan akun login. Cart menampilkan harga berjalan dan pajak; stok baru dikurangi ketika checkout berhasil dan order dibuat.

## 1. Akses dan daftar cart

Buka **Commerce → Carts** atau [daftar Carts](/carts). Daftar menampilkan customer, status cart, jumlah item, waktu dibuat, dan tautan detail. Hasil diurutkan dari yang terbaru dan ditampilkan 10 cart per halaman.

1. Cari nama, email, atau nomor telepon customer.
2. Pilih status aktif/nonaktif bila diperlukan.
3. Tekan **Terapkan**, atau pilih **Reset** untuk mengosongkan filter.
4. Pilih **Detail** untuk membuka isi dan nilai cart.

Pencarian memangkas spasi awal/akhir dan mencocokkan sebagian teks tanpa membedakan kapitalisasi. Pencarian tidak memiliki batas panjang server khusus. Filter status hanya diterapkan untuk `active` atau `inactive`; nilai lain diabaikan.

## 2. Membuat cart dan menambahkan produk pertama

Pilih **Add to Cart** pada daftar. Pilih customer yang belum dihapus; gunakan pencarian customer pada form dan periksa nama, email, serta nomor telepon yang muncul. Pilih satu produk aktif dengan stok tersedia, masukkan quantity, lalu pilih **Buat cart dan tambahkan produk**.

Pembuatan cart dan item pertama berjalan dalam satu transaksi. Jika produk tidak aktif atau stok tidak cukup, pembuatan cart juga dibatalkan. Cart baru berstatus `active`.

## 3. Menambahkan produk ke cart aktif

Dari detail cart aktif, pilih **Add to Cart**. Pilih produk lalu quantity, kemudian **Tambahkan produk**. Produk yang sudah ada di cart tidak membuat baris kedua; quantity pada baris yang sama ditambah. Total quantity produk tersebut tetap harus muat dalam stok terkini.

Cart `inactive` tidak dapat menerima item baru. Tombol tambah item tidak ditampilkan untuk cart tersebut, dan server tetap menolak permintaan perubahan.

## 4. Mengubah quantity dan menghapus item

Gunakan tombol `+` dan `−` pada baris item untuk memperbarui quantity. Tampilan subtotal langsung dihitung ulang saat request dikirim. Jika server menolak, quantity dan total dikembalikan ke nilai sebelumnya dan pesan kesalahan ditampilkan.

- Quantity tidak dapat diturunkan di bawah 1. Untuk mengeluarkan produk sepenuhnya, gunakan **Hapus item**.
- Quantity dapat dinaikkan hanya selama hasilnya tidak melebihi stok terkini.
- Jika stok produk turun setelah item masuk cart, quantity dapat dikurangi walau stok saat ini lebih rendah daripada quantity lama.
- Produk yang inactive atau soft-deleted tetap tampak di cart lama, tetapi quantity tidak dapat diubah. Hapus item tersebut sebelum checkout.
- **Hapus item** meminta konfirmasi browser. Penghapusan hanya tersedia pada cart aktif dan dicatat pada audit.

Cart tidak mereservasi stok. Cart lain dapat memakai stok yang sama; checkout akan memeriksa ulang ketersediaan.

## 5. Membaca harga, pajak, dan total

Detail menampilkan harga efektif produk saat ini: harga promo bila tersedia, jika tidak harga reguler. Subtotal tiap baris = harga satuan × quantity. Subtotal cart adalah jumlah subtotal semua baris. Pajak dihitung 11% dari subtotal, dibulatkan ke rupiah terdekat (`intdiv((subtotal × 11) + 50, 100)`); grand total adalah subtotal ditambah pajak.

Cart tidak menyimpan snapshot harga. Jika harga produk berubah, cart menampilkan harga baru. Saat checkout, Orders membuat snapshot nama, SKU, quantity, harga, subtotal item, dan informasi customer untuk transaksi.

## 6. Checkout menjadi order

Pada detail cart aktif, pilih **Checkout**. Tindakan ini memerlukan permission `orders.create` dan meminta konfirmasi browser. Checkout merupakan alur Orders Management yang dimulai dari cart:

1. Cart harus masih aktif dan memiliki setidaknya satu item.
2. Setiap produk harus masih tersedia, belum dihapus, dan berstatus aktif.
3. Stok terkini setiap produk harus cukup untuk quantity cart.
4. Bila semua pemeriksaan lulus, order dibuat dengan status `processing`, pajak 11%, dan metode pembayaran `transfer`; stok dikurangi dan cart menjadi `inactive`.
5. Jika pemeriksaan gagal, transaksi dibatalkan: order dan perubahan stok tidak disimpan, cart tetap aktif. Perbaiki quantity atau hapus/ganti produk yang tidak tersedia lalu coba lagi.

Checkout tidak meminta field input tambahan. Error validasi checkout ditampilkan pada detail cart. Setelah berhasil, aplikasi membuka detail order baru.

Jika order processing dibatalkan kemudian, Orders mengembalikan stok, tetapi cart tetap inactive. Buat cart baru jika transaksi perlu dimulai kembali.

## 7. Menghapus cart

Pada detail cart, pilih **Hapus cart permanen** lalu konfirmasi dialog browser. Tindakan memerlukan permission `carts.delete`, berlaku untuk cart aktif maupun inactive, dan tidak meminta alasan.

Cart beserta seluruh item dihapus permanen. Sebelum penghapusan, audit menyimpan snapshot customer dan daftar produk/quantity; catatan audit tetap ada setelah cart dihapus. Order yang sudah dibuat saat checkout tetap tersimpan sebagai riwayat transaksi.

## 8. Audit log

Pilih **Audit Logs** pada daftar untuk menelusuri seluruh cart, atau lihat audit spesifik dari halaman detail cart. Pencarian global mencocokkan event, ID cart, nama customer, atau nama produk. Pencarian memangkas spasi dan tidak memiliki batas panjang server khusus. Hasil global memakai 20 catatan per halaman; audit detail cart memakai 10.

Event yang dicatat meliputi `cart.created`, `cart.item_added`, `cart.item_quantity_updated`, `cart.item_removed`, dan `cart.deleted`. Metadata menyimpan identitas customer/produk serta quantity sebelum/sesudah yang relevan. Setelah cart dihapus, ID referensi dan snapshot tetap tersedia di audit global.

## Validasi input Cart

Validasi server untuk membuat cart sekaligus menambah item:

| Field | Aturan |
| --- | --- |
| Customer (`customer_id`) | Wajib, integer, harus menunjuk customer yang belum soft-deleted. |
| Produk (`product_id`) | Wajib, integer, harus menunjuk produk yang belum soft-deleted; server juga mewajibkan status produk `active`. |
| Quantity (`quantity`) | Wajib, integer minimal 1. Tidak ada batas maksimum angka eksplisit pada rule form; aturan bisnis membatasi total quantity agar tidak melebihi stok tersedia. |

Validasi server untuk menambahkan item ke cart yang sudah ada:

| Field | Aturan |
| --- | --- |
| Produk (`product_id`) | Wajib, integer, harus menunjuk produk yang belum soft-deleted dan berstatus `active`. |
| Quantity (`quantity`) | Wajib, integer minimal 1. Jika produk sudah ada, quantity ini ditambahkan ke quantity saat ini; hasil penjumlahan tidak boleh melebihi stok terkini. |

Validasi server saat mengubah quantity melalui tombol `+`/`−`:

| Field | Aturan |
| --- | --- |
| Quantity (`quantity`) | Wajib, integer minimal 1. Produk harus masih aktif dan belum dihapus. Jika quantity baru lebih besar dari quantity sebelumnya, nilainya tidak boleh melebihi stok terkini; penurunan quantity diperbolehkan untuk membantu memperbaiki cart setelah stok turun. |

Cart harus aktif untuk tambah, ubah, atau hapus item. Item yang diubah/dihapus harus benar-benar milik cart tersebut. Quantity yang gagal validasi ditolak tanpa mengubah data cart. Checkout melakukan pemeriksaan ulang status cart, item, status produk, dan stok terkini di dalam transaksi terkunci.

## Permission fitur

- `carts.view`: daftar, detail, dan audit.
- `carts.create`: membuat cart dan menambahkan item.
- `carts.update`: mengubah quantity dan menghapus item.
- `carts.delete`: menghapus cart permanen.
- `orders.create`: menjalankan checkout dari cart aktif.

Permission Cart diberikan langsung kepada user. Super-admin menerima seluruh permission Cart melalui seeder proyek.

---

© 2026 Quraisenterprise. All rights reserved.
