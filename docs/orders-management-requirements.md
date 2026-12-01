# Orders Management — Requirements

Status: Final — implementasi selesai

## Tujuan

Mengelola transaksi yang dibuat dari cart pada dashboard backoffice. Order menyimpan snapshot customer, produk, harga, pajak, dan quantity ketika checkout, serta mencatat pembayaran, pembatalan, dampak stok, audit, dan invoice.

## Baseline dan integrasi

- Fitur keenam roadmap setelah Cart Management. Stack Laravel 13, PHP 8.3, PostgreSQL, Blade/Livewire; tema dark/night dan timezone `Asia/Jakarta`.
- Route berada dalam autentikasi admin dashboard. Spatie permission diberikan langsung kepada user; super-admin menerima permission Orders melalui seeder.
- Cart checkout hanya sekali: sukses menonaktifkan cart; gagal me-rollback order dan stok, menjaga cart tetap `active`, lalu kembali ke detail cart dengan alasan kegagalan.
- Produk inactive/soft-deleted dapat ditampilkan dalam order lama, tetapi checkout harus menolaknya.
- Stok hanya berubah melalui `ProductStockService::decreaseForOrderItem` saat checkout dan `restoreForCancelledOrderItem` saat pembatalan.
- Snapshot order/item bersifat immutable. Test suite tidak dijalankan kecuali pengguna memintanya.
- Data master customer dikelola melalui [Customer Management](customer-management-requirements.md); perubahan master tidak mengubah snapshot customer pada order lama.
- Detail customer menyediakan tab riwayat order yang menampilkan transaksi berdasarkan relasi customer, termasuk transaksi soft-deleted. Akses detail order dari tab tetap memerlukan `orders.view`.

## Checkout

Order hanya dibuat dari cart aktif. Satu checkout membuat satu order dengan seluruh item cart dan snapshot customer. Checkout menggunakan database transaction dengan maksimal dua percobaan. Baris produk dikunci dengan `lockForUpdate` dalam urutan ID konsisten. Status produk, soft-delete, harga efektif, dan stok divalidasi ulang ketika lock diperoleh sebelum snapshot ditulis. Penulisan order, item, audit, stock movement, pengurangan stok, serta perubahan cart menjadi inactive atomik; kegagalan apa pun me-rollback semuanya. Perubahan produk/stok yang mematuhi row lock menunggu checkout selesai. Tidak ada pembuatan order langsung.

## Lifecycle, pembayaran, dan pembatalan

- Status awal `processing`.
- Transisi yang diizinkan: `processing → paid` atau `processing → cancelled`.
- `Set As Paid` menandai transaksi selesai. Semua order menggunakan metode transfer; admin mengisi referensi transfer dan sistem mencatat waktu bayar otomatis.
- Pembatalan hanya boleh dari `processing`, bersifat final, dan mengembalikan stok lewat `restoreForCancelledOrderItem`. Order paid/cancelled tidak dapat dibuka kembali; order baru dibuat melalui cart baru.
- Stok dikurangi sekali di dalam transaksi checkout menggunakan `decreaseForOrderItem`.

## Snapshot dan nilai transaksi

Snapshot order memuat nomor unik format `ORD-YYYYMM-000001`, customer name/email/phone, subtotal, tarif/jumlah pajak, grand total, mata uang `IDR`, status, metode pembayaran, referensi/waktu pembayaran, dan timestamp. Snapshot item memuat product ID nullable, nama/SKU produk, quantity, harga unit efektif, dan subtotal. Harga belum termasuk pajak; tarif pajak final 11%, dibulatkan ke rupiah terdekat. Diskon, ongkos/biaya lain, alamat, dan catatan tidak termasuk lingkup.

## Dashboard dan invoice

Dashboard menyediakan daftar, detail, Audit Logs global/detail, dan invoice. Pencarian mencakup nomor order serta nama/email/nomor telepon customer; filter mencakup status dan rentang tanggal order; pagination aktif. Snapshot tidak dapat diedit. Order tidak dihapus dari UI; status cancelled mempertahankan transaksi dan audit. Skema mendukung soft delete untuk kebutuhan administratif mendatang. Invoice berupa halaman HTML yang ramah cetak dan dapat dicetak/disimpan sebagai PDF dari browser. Export CSV tidak termasuk lingkup.

## Permission dan audit

Permission langsung ke user:

- `orders.view`: daftar, detail, invoice, dan audit.
- `orders.create`: checkout cart.
- `orders.update`: Set As Paid.
- `orders.cancel`: membatalkan order.

Audit permanen mencatat event order dibuat, dibayar, dan dibatalkan beserta actor, waktu, referensi, status sebelum/sesudah, snapshot relevan, serta alasan pembatalan opsional. Stock movement tetap dicatat ProductStockService. Perubahan tidak di-broadcast melalui Reverb/WebSocket pada tahap ini.

## Riwayat perubahan

- 2026-11-26: Draft awal dibuat setelah Cart Management selesai.
- 2026-11-26: Pengguna menetapkan checkout hanya dari cart aktif; transaksi atomik, retry dua kali, row lock dan validasi ulang produk; cart gagal tetap aktif; status awal processing; pembatalan sebelum selesai memulihkan stok; transaksi pajak 11% IDR; transfer tanpa gateway; Set As Paid menampung referensi dan waktu otomatis; invoice diperlukan; snapshot immutable, tanpa penghapusan UI maupun broadcast.
- 2026-11-26: Pengguna menegaskan alur `processing → paid` dengan paid sebagai selesai. Detail pencarian/filter dan invoice cetak HTML ditetapkan untuk melengkapi operasi tahap awal.
- 2026-11-26: Alasan pembatalan ditambahkan sebagai input opsional dan disimpan pada audit order.
- 2026-11-26: UI pembatalan memakai modal di baris aksi detail order, dengan alasan opsional.
- 2026-11-26: Pengguna menyatakan Orders Management selesai.
- 2026-11-30: Integrasi Customer Management menambahkan riwayat order pada detail customer, termasuk transaksi soft-deleted.

---

© 2026 Quraisenterprise. All rights reserved.
