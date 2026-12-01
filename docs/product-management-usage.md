# Product Management — Panduan Penggunaan

Panduan ini menjelaskan cara mengelola katalog produk melalui menu **Products**. Menu dokumentasi ini tersedia di **Documentation → Product Management → Panduan Penggunaan**.

## Hak akses

Halaman dan tindakan yang tersedia mengikuti permission akun:

- `products.view`: melihat daftar, detail, dan audit produk.
- `products.create`: membuat dan menduplikasi produk.
- `products.update`: mengubah produk, status, dan memulihkan produk yang dihapus.
- `products.delete`: menghapus produk (soft delete).
- `products.stock-adjust`: menambah atau mengurangi stok.
- `products.import` dan `products.export`: import atau export CSV.
- `product-categories.view`: memilih kategori produk pada form. Kategori bersifat opsional.

Jika tombol atau halaman tidak tersedia, minta administrator memeriksa permission akun.

## 1. Menemukan produk

1. Buka **Products → Products**.
2. Cari berdasarkan nama atau teks status `active` / `inactive`.
3. Gunakan filter status untuk memilih aktif, nonaktif, atau semua status.
4. Gunakan filter data untuk menampilkan produk yang belum dihapus, hanya produk terhapus, atau semua data.
5. Pilih **Detail** untuk melihat informasi, gambar, riwayat stok, dan audit produk.

Daftar menampilkan 10 produk per halaman.

## 2. Membuat produk

1. Pilih **Tambah produk**.
2. Isi nama, harga, dan status. Produk baru memiliki stok 0 dan status awal nonaktif.
3. SKU dan slug boleh dikosongkan. Sistem akan membuat SKU seperti `PRD-000001` dan slug dari nama.
4. Isi harga promo bila diperlukan. Harganya harus lebih rendah dari harga normal.
5. Tambahkan kategori bila kategori tersedia dan akun memiliki permission kategori.
6. Unggah gambar utama. Galeri bersifat opsional.
7. Pilih **Buat produk**. Setelah produk dibuat, buka detail produk untuk menambah stok.

## 3. Mengubah produk dan gambar

Buka detail produk lalu pilih **Ubah**. Perbarui informasi yang diperlukan dan simpan. Pada edit, gambar utama boleh dibiarkan kosong untuk mempertahankan gambar saat ini. Untuk menghapus gambar galeri, tandai gambar yang ingin dilepas; gambar yang dilepas tidak menghapus berkas lama dari penyimpanan.

## 4. Mengatur stok

Dari detail produk, pilih penyesuaian stok, tentukan **Masuk** atau **Keluar**, masukkan jumlah, lalu simpan. Jumlah yang dimasukkan selalu positif. Stok keluar tidak dapat membuat saldo stok menjadi negatif. Catatan bersifat opsional. Setiap penyesuaian mencatat saldo sebelum dan sesudah, waktu, pelaku, serta audit.

## 5. Status, duplikasi, hapus, dan pulihkan

- Aktifkan atau nonaktifkan produk dari detail. Produk nonaktif tidak dapat dipakai untuk checkout.
- **Duplikasi** membuat produk baru berstatus nonaktif dengan stok 0. Detail, gambar, dan relasi kategori disalin; SKU dan slug dibuat baru. Periksa data salinan sebelum digunakan.
- **Hapus** memindahkan produk ke daftar terhapus (soft delete). Produk dapat dipulihkan dari daftar/detail produk terhapus. Riwayat dan gambar lama tetap tersimpan.

## Validasi form produk

Aturan berikut diterapkan server saat membuat dan mengubah produk. Jika validasi gagal, form menampilkan pesan kesalahan dan nilai yang sudah diisi dipertahankan.

| Field | Aturan |
| --- | --- |
| Nama (`name`) | Wajib, teks, maksimal 255 karakter, harus unik. Saat mengedit, nama produk yang sedang diedit boleh tetap dipakai. |
| SKU (`sku`) | Opsional, teks, maksimal 64 karakter, harus unik bila diisi. Jika kosong saat dibuat, SKU dibuat otomatis. Saat edit, SKU kosong mempertahankan SKU lama. |
| Slug (`slug`) | Opsional, teks, maksimal 255 karakter, harus unik bila diisi. Jika kosong, slug dibuat dari nama dan diberi akhiran angka bila sudah digunakan. |
| Deskripsi (`description`) | Opsional, teks, maksimal 10.000 karakter. |
| Harga (`price`) | Wajib, bilangan bulat, minimal 0 dan maksimal 1.000.000.000 IDR. Tidak menerima desimal. |
| Harga promo (`promo_price`) | Opsional; jika diisi harus bilangan bulat minimal 0 dan lebih kecil dari harga normal. |
| Status (`status`) | Wajib, hanya `active` atau `inactive`. Produk baru pada form berstatus awal `inactive`. |
| Gambar utama (`primary_image`) | Wajib saat membuat produk, opsional saat mengedit. Harus berupa gambar WEBP/JPG/JPEG/PNG, maksimal 500 KB, minimal 500×500 piksel, dan rasio 1:1. |
| Gambar galeri (`gallery_images`) | Opsional, berupa daftar maksimal 3 file baru per submit. Setiap file mengikuti format, ukuran, dimensi, dan rasio yang sama dengan gambar utama. Pada edit, total gambar galeri tersisa setelah gambar lama yang dipilih untuk dihapus dan file baru ditambahkan tidak boleh lebih dari 3. |
| Kategori (`categories`) | Opsional, berupa daftar ID integer. Setiap ID harus menunjuk kategori yang masih tersedia (belum soft-deleted). Field ini hanya dapat dikelola oleh akun dengan permission `product-categories.view`. |
| Hapus gambar galeri (`remove_gallery_ids`) | Opsional, berupa daftar ID integer gambar galeri. Hanya gambar galeri milik produk tersebut yang dilepas. |

SKU, nama, dan slug harus berbeda dari produk lain. Gambar utama diwajibkan hanya ketika membuat produk; mengganti gambar utama ketika edit tidak wajib.

## Validasi penyesuaian stok dan status

Penyesuaian stok menerima:

- `movement`: wajib, hanya `in` (masuk) atau `out` (keluar).
- `quantity`: wajib bilangan bulat dari 1 sampai 2.147.483.647.
- `note`: opsional teks maksimal 1.000 karakter.
- Operasi keluar ditolak bila stok yang tersedia tidak cukup.

Perubahan status menerima field `status` yang wajib bernilai `active` atau `inactive`.

## Import dan export CSV

1. Siapkan CSV berkoma dengan header wajib `name,price`.
2. Header opsional: `sku,slug,description,promo_price,stock,status`.
3. Di daftar Products, pilih file pada bagian **Import CSV**, kemudian pilih **Import produk**.
4. Hasil menampilkan jumlah baris berhasil dan gagal. Baris invalid dilewati, sedangkan baris valid tetap diimpor. Pesan kesalahan hingga 50 baris pertama ditampilkan.
5. Gunakan **Export CSV** untuk mengunduh data produk yang belum soft-deleted.

Validasi file CSV:

- File wajib ada, berupa file CSV/TXT, dan maksimal 20 MB.
- File harus dapat dibaca dan memiliki header yang mencakup `name` dan `price` (huruf besar/kecil pada header dinormalisasi).
- Setiap baris harus memiliki jumlah kolom yang sama dengan header. Baris kosong dilewati.
- Nama wajib berupa teks maksimal 255 karakter dan unik; SKU opsional teks maksimal 64 karakter dan unik; slug opsional teks maksimal 255 karakter dan unik.
- Deskripsi opsional berupa teks. Harga wajib integer antara 0 dan 1.000.000.000. Harga promo opsional integer minimal 0 dan harus lebih rendah dari harga.
- Stok opsional integer antara 0 dan 2.147.483.647. Status opsional, jika diisi hanya `active` atau `inactive`.
- SKU kosong dibuat otomatis, slug kosong dibuat dari nama, status kosong menjadi `inactive`, dan stok kosong menjadi 0. Stok awal di atas 0 dicatat sebagai pergerakan stok masuk.
- CSV tidak mengimpor gambar atau kategori.

## Bantuan validasi

Jika data ditolak, periksa pesan di dekat field yang bermasalah. Untuk SKU, nama, atau slug yang sudah dipakai, ubah nilainya atau kosongkan SKU/slug agar dibuat otomatis (nama wajib tetap unik). Untuk galeri penuh, pilih gambar lama untuk dihapus sebelum menambahkan gambar baru.

---

© 2026 Quraisenterprise. All rights reserved.
