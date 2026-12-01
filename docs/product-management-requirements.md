# Product Management — Requirements

Status: Selesai — requirement dan implementasi final

## Tujuan

Mengelola data produk yang digunakan dashboard untuk kategori, cart, dan order.

## Baseline proyek

- Product Management adalah fitur ketiga dalam roadmap, setelah Authentication/Authorization dan Admin Management.
- Stack: Laravel 13, PHP 8.3, PostgreSQL, Blade/Livewire, Reverb/WebSocket, Spatie Laravel Permission.
- Tampilan menggunakan tema dark/night.
- Permission produk disimpan langsung pada user melalui Spatie Laravel Permission.
- Product Category Management mengikuti Product Management pada roadmap dan memiliki dokumentasi requirement/teknis tersendiri.

## Keputusan requirement

### Data produk

- Field wajib: SKU, nama, slug, harga, status, dan stok. Kategori bersifat opsional.
- Nama, SKU, dan slug unik.
- SKU rekomendasi yang dipakai: `PRD-000001` — prefix `PRD-` diikuti sequence numerik minimal enam digit, diturunkan dari ID produk, dibuat otomatis, dan tidak berubah. SKU unik yang diberikan saat import tetap dapat digunakan.
- Produk tahap pertama adalah produk sederhana, tanpa variasi.
- Status hanya aktif/nonaktif; produk baru default nonaktif.
- Harga dalam IDR, bilangan bulat tanpa desimal, dengan batas maksimum IDR 1.000.000.000.
- Harga promo tersedia dan opsional.
- Tarif pajak 11% akan dibahas dan diterapkan pada tahap Cart/Orders; Product Management tidak menghitung atau menyimpan pajak.
- Produk baru memulai stok 0. Penyesuaian stok masuk/keluar dilakukan dari detail produk dan setiap perubahan dicatat.
- Penyesuaian stok menerima jumlah positif dan catatan opsional; pengeluaran tidak boleh membuat stok negatif.
- Produk menyimpan jumlah stok. Perubahan stok order dan pembatalan order di fitur Orders nanti harus memakai alur stok yang sama.

### Operasi dan daftar

- Operasi yang diperlukan: daftar, detail, tambah, ubah, soft delete, aktif/nonaktif, duplikasi, bulk import, dan export.
- Kolom daftar: nama, stok, harga, harga promo, status, dan action.
- Pencarian berdasarkan nama dan status; filter berdasarkan status.
- Filter status memiliki pilihan aktif, nonaktif, atau semua. Filter cakupan data menyediakan produk normal, hanya produk soft-deleted, atau semua data termasuk soft-deleted.
- Duplikasi membuat produk terpisah untuk mempercepat pembuatan produk serupa; detail dan gambar disalin, sedangkan SKU/nama/slug dibuat baru, status nonaktif, dan stok 0. Duplikasi bukan fitur variasi produk.
- Pagination default 10 produk per halaman.
- Bulk import/export menggunakan CSV. Header wajib `name,price`; kolom opsional `sku,slug,description,promo_price,stock,status`. Import stok awal dicatat sebagai stok masuk. Gambar dan kategori belum termasuk import CSV.

### Kategori

- Integrasi relasi many-to-many dengan Product Category Management dijelaskan pada [requirements Product Category Management](product-category-management-requirements.md).
- Produk dapat dibuat dan diaktifkan tanpa kategori.

### Gambar produk

- Satu gambar utama dan maksimal tiga gambar galeri.
- Gambar utama wajib ketika produk dibuat; galeri opsional.
- File disimpan di `storage/app/public/products` melalui public filesystem disk Laravel.
- Gambar utama dan thumbnail galeri pada halaman detail dapat diklik untuk dibuka dalam modal berukuran besar. Modal menyediakan slider sebelumnya/berikutnya dan navigasi keyboard.
- Format: WEBP, JPG, JPEG, atau PNG.
- Rasio 1:1, dimensi minimum 500×500 piksel, ukuran maksimum 500 KB per gambar.

### Authorization dan audit

- Super-admin mendapat semua permission produk secara langsung secara default.
- User dengan role lain hanya dapat mengakses operasi yang permission `products.*`-nya diberikan langsung.
- Audit log mencatat perubahan produk, harga, stok, status, gambar, kategori, dan penghapusan.
- Tidak diperlukan konfirmasi atau alasan untuk operasi Product Management.
- Permission tambahan untuk import, export, dan penyesuaian stok adalah `products.import`, `products.export`, dan `products.stock-adjust`; semuanya juga diberikan langsung kepada super-admin oleh seeder.

### Cart, order, dan penghapusan

- Produk nonaktif tetap dapat ditampilkan pada cart dan order lama.
- Produk nonaktif tidak dapat dipakai untuk checkout.
- Produk yang soft-deleted tetap dapat dirender untuk cart yang sudah ada, tetapi checkout harus ditolak.
- Order yang sudah terjadi tetap dapat menampilkan produk soft-deleted.
- Soft delete dipilih; aturan purge permanen belum ditentukan.

## Batasan

- Product Category Management telah menambahkan skema dan relasi many-to-many; aturan lanjutannya ada di dokumentasi fitur kategori.
- Integrasi Cart dan Orders tersedia: cart lama dapat menampilkan produk inactive/soft-deleted; checkout menolak produk tersebut, memvalidasi stok dan harga terkini di bawah row lock, serta mengubah stok melalui `ProductStockService` dalam transaksi order.
- Produk soft-deleted tidak dihapus permanen melalui UI dan gambar tidak dibuang saat soft delete agar cart/order lama dapat mempertahankan referensinya.

Implementasi selesai dan dijelaskan dalam [dokumentasi teknis Product Management](product-management-technical.md). Product Category Management telah dibuat sebagai fitur terpisah. Fitur berikutnya mengikuti roadmap proyek, yaitu Cart Management.

## Riwayat perubahan

- 2026-11-25: Draft awal dibuat sesuai roadmap proyek.
- 2026-11-25: Requirement diperbarui dari jawaban pengguna untuk CRUD, data produk, harga, stok, gambar, izin, audit, soft delete, dan perilaku produk di cart/order.
- 2026-11-25: Dikonfirmasi kategori boleh kosong dan produk tetap dapat aktif sebelum Product Category Management; pajak 11% ditunda untuk dibahas pada Cart/Orders.
- 2026-11-25: Implementasi Product Management selesai; dokumentasi teknis dibuat dan roadmap diperbarui ke Product Category Management.
- 2026-11-25: Requirement diperbarui: gambar pada detail produk dapat diperbesar dalam modal dengan slider.
- 2026-11-25: Klarifikasi: kategori boleh kosong dan produk dapat aktif sebelum Product Category Management; pajak 11% ditunda sampai Cart/Orders. SKU `PRD-000001` dipakai sebagai format otomatis yang direkomendasikan.
- 2026-11-25: Requirement final diselaraskan dengan implementasi: CSV untuk bulk import/export, stok awal 0 (import dicatat sebagai movement), gambar utama wajib saat create, kategori opsional, dan pajak ditangani pada fitur Cart/Orders.
- 2026-11-25: Product Management dinyatakan selesai; perilaku filter data, duplikasi, dan alur penyesuaian stok didokumentasikan sesuai implementasi.

---

© 2026 Quraisenterprise. All rights reserved.
