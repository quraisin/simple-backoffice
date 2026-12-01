# Orders Management — Panduan Penggunaan

Orders Management mencatat transaksi yang dibuat dari cart. Order menyimpan snapshot customer, produk, quantity, harga, dan nilai transaksi saat checkout. Order tidak dibuat atau diedit langsung dari daftar; alur pembuatan selalu dimulai dari cart.

## 1. Akses dan daftar order

Buka **Commerce → Orders** atau [daftar Orders](/orders). Halaman menampilkan nomor order, customer, status, total, tanggal dibuat, dan tombol detail. Daftar menampilkan 15 order per halaman, terbaru lebih dulu.

1. Cari nomor order, nama customer, email, atau nomor telepon.
2. Pilih status `processing`, `paid`, atau `cancelled`, atau biarkan kosong untuk semua status.
3. Isi tanggal **Dari tanggal** dan/atau **Sampai tanggal** untuk membatasi tanggal order.
4. Tekan **Terapkan**; gunakan **Reset** untuk menghapus seluruh filter.
5. Pilih **Detail** untuk melihat snapshot transaksi dan tindakan yang tersedia.

Pencarian memangkas spasi awal/akhir dan mencocokkan sebagian teks tanpa membedakan kapitalisasi. Filter status hanya diterapkan untuk tiga status yang dikenal; nilai lain diabaikan. Input tanggal menggunakan kontrol tanggal browser, tetapi controller tidak menerapkan validasi server khusus pada `date_from` atau `date_to`; parameter yang terisi langsung digunakan sebagai batas `whereDate`.

## 2. Membuat order melalui checkout cart

Order dibuat dengan checkout dari detail cart, bukan melalui tombol tambah order pada halaman Orders. Buka cart aktif yang telah berisi item, periksa customer, produk, quantity, harga, pajak, dan total. Pilih **Checkout** lalu konfirmasi dialog.

Checkout memerlukan permission `orders.create` dan memastikan:

- Cart masih berstatus `active` dan mempunyai minimal satu item.
- Semua produk pada cart masih ada, belum soft-deleted, dan berstatus `active`.
- Stok terkini setiap produk mencukupi quantity yang diminta.

Pemeriksaan dan pembuatan order berlangsung dalam transaksi dengan row lock. Checkout sukses membuat satu order `processing`, menyimpan snapshot seluruh item dan customer, mengurangi stok, mencatat audit, lalu mengubah cart menjadi `inactive`. Nomor order dibuat otomatis dengan format `ORD-YYYYMM-000001`.

Jika cart sudah tidak aktif/kosong, produk tidak tersedia, atau stok berubah dan tidak mencukupi, checkout gagal dan kembali ke detail cart dengan pesan kesalahan. Tidak ada order atau perubahan stok yang tersimpan; cart tetap aktif agar dapat diperbaiki. Hapus/ganti produk yang tidak tersedia atau turunkan quantity, lalu coba lagi.

## 3. Membaca detail order dan snapshot

Detail menampilkan nomor, status, snapshot nama/email/telepon customer, tanggal dibuat, metode pembayaran, referensi transfer dan waktu pembayaran bila tersedia, serta mata uang. Tabel item menampilkan nama dan SKU snapshot, harga unit, quantity, dan subtotal item.

Nilai pada order tidak mengikuti perubahan katalog berikutnya. Mengubah harga/nama produk atau data customer setelah checkout tidak mengubah order lama. Snapshot transaksi tidak dapat diedit dari UI.

Subtotal order merupakan jumlah subtotal item. Pajak 11% dihitung dari subtotal dan dibulatkan ke rupiah terdekat (`intdiv((subtotal × 11) + 50, 100)`). Grand total = subtotal + pajak. Mata uang order adalah IDR dan metode pembayaran yang dibuat saat checkout adalah transfer.

## 4. Menandai pembayaran sebagai paid

Untuk order berstatus `processing`, user dengan permission `orders.update` dapat mengisi **Referensi transfer** pada bagian **Set As Paid**, lalu memilih tombol **Set As Paid**. Aplikasi mengunci order dan hanya mengizinkan transisi `processing → paid`.

Waktu pembayaran (`paid_at`) diisi otomatis oleh sistem. Referensi pembayaran dan transisi status dicatat pada audit. Order `paid` dianggap selesai dan tidak dapat dibatalkan atau diproses ulang.

### Validasi referensi pembayaran

| Field | Aturan |
| --- | --- |
| Referensi transfer (`payment_reference`) | Wajib berupa teks, maksimal 255 karakter. Spasi awal/akhir dipangkas saat disimpan; nilai kosong setelah pemangkasan ditolak oleh validasi wajib. |

Jika status order bukan `processing`, server menolak tindakan dengan pesan bahwa hanya order processing dapat ditandai paid.

## 5. Membatalkan order dan mengembalikan stok

Untuk order `processing`, user dengan permission `orders.cancel` dapat memilih **Batalkan order**. Masukkan alasan bila diperlukan lalu pilih **Konfirmasi pembatalan**. Status berubah menjadi `cancelled`, stok item dipulihkan melalui alur stock movement, dan event audit dibuat.

Pembatalan bersifat final. Order paid atau cancelled tidak dapat dibuka kembali. Cart asal tetap inactive; jika transaksi harus dibuat ulang, siapkan cart baru dan lakukan checkout kembali.

### Validasi pembatalan

| Field | Aturan |
| --- | --- |
| Alasan (`reason`) | Opsional, berupa teks, maksimal 2.000 karakter. Spasi awal/akhir dipangkas; teks kosong setelah pemangkasan disimpan sebagai tidak ada alasan. |

Pembatalan hanya diterima untuk status `processing`. Jika order sudah paid atau cancelled, server menolak perubahan. Order dan pengembalian stok diproses dalam satu transaksi agar keduanya tidak terpisah.

## 6. Mencetak invoice

Pada detail order pilih **Invoice**. Invoice dibuka sebagai halaman HTML yang ramah cetak. Gunakan tombol **Print / Save as PDF** atau dialog cetak browser untuk mencetak atau menyimpan sebagai PDF.

Invoice menampilkan nomor/tanggal/status order, customer, metode pembayaran dan referensinya bila telah dibayar, snapshot item, subtotal, pajak, dan grand total. Invoice tidak mengubah transaksi.

## 7. Audit order

Audit tersedia pada detail order dan melalui [Audit Logs Orders](/orders/audit). Detail order menampilkan 10 event per halaman. Audit global menampilkan 20 event per halaman dan dapat dicari berdasarkan event, nomor referensi order, atau konten metadata.

Event utama adalah `order.created`, `order.paid`, dan `order.cancelled`. Metadata menyimpan status sebelum/sesudah, snapshot item dan nilai transaksi, detail pembayaran, atau alasan pembatalan bila ada. Pergerakan stok juga dicatat dalam audit Product Management. Audit tidak menyediakan filter status/tanggal terpisah.

## Validasi dan batasan input

Selain field payment reference dan cancellation reason di atas, checkout tidak meminta field input. Pemeriksaannya berupa aturan bisnis server:

| Data | Pemeriksaan saat checkout |
| --- | --- |
| Cart | Wajib aktif dan tidak boleh kosong. Checkout ulang cart inactive ditolak. |
| Produk item | Wajib masih ditemukan, belum soft-deleted, dan berstatus `active`. |
| Stok item | Stok terkini harus sekurangnya sama dengan quantity pada cart. |
| Nilai order | Harga efektif dibaca ulang saat checkout; subtotal, pajak, dan grand total dihitung server-side. |

Filter daftar dan pencarian audit tidak mempunyai validasi panjang server khusus. Status daftar hanya mengenali `processing`, `paid`, dan `cancelled`. Tidak ada form untuk membuat order langsung, mengubah snapshot/item order, menghapus order, atau mengekspor order.

## Permission fitur

- `orders.view`: daftar, detail, invoice, dan audit.
- `orders.create`: checkout cart aktif untuk membuat order.
- `orders.update`: menandai order processing sebagai paid.
- `orders.cancel`: membatalkan order processing dan memulihkan stok.

Permission diberikan langsung kepada user. Super-admin menerima seluruh permission Orders melalui seeder proyek.

---

© 2026 Quraisenterprise. All rights reserved.
