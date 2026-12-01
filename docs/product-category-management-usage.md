# Product Category Management — Panduan Penggunaan

Panduan ini menjelaskan pengelolaan kategori dan relasinya dengan produk. Gunakan kategori untuk mengelompokkan katalog. Struktur kategori dibatasi menjadi dua tingkat: kategori parent dan kategori child.

## 1. Akses dan mengenali daftar kategori

Buka **Products → Product Category**. Menu ini memerlukan permission `product-categories.view`. Tindakan tambah, ubah, hapus, dan pulihkan memerlukan permission masing-masing.

Daftar menampilkan nama, slug, parent, jumlah child, jumlah produk terkait, dan tombol **Detail**. Kategori root ditampilkan sebelum kategori child, lalu nama diurutkan alfabetis. Daftar menampilkan 10 kategori per halaman.

1. Cari sebagian nama atau slug pada kotak pencarian.
2. Pilih cakupan **Kategori tersedia**, **Hanya terhapus**, atau **Semua termasuk terhapus**.
3. Tekan **Terapkan**. Gunakan **Reset** untuk kembali ke cakupan default.
4. Pilih **Detail** pada baris kategori untuk melihat hierarki, produk terkait, dan audit.

Pencarian memangkas spasi awal/akhir lalu melakukan pencocokan sebagian tanpa membedakan kapitalisasi. Parameter pencarian dan cakupan tidak memiliki validasi panjang server khusus; nilai cakupan selain `only` dan `all` diperlakukan sebagai kategori tersedia.

## 2. Membuat kategori

Pilih **Tambah kategori**, isi nama, dan tentukan slug bila ingin memakai permalink khusus. Biarkan slug kosong untuk membuatnya otomatis dari nama. Pilih kategori induk bila kategori ini akan menjadi child; biarkan pilihan induk kosong untuk membuat kategori root.

Tekan **Buat kategori** untuk menyimpan. Kategori tidak memiliki field status atau deskripsi. Kategori baru dapat langsung dipilih pada form produk oleh user yang memiliki permission kategori.

## 3. Mengubah nama, slug, dan struktur parent-child

Dari detail kategori yang masih aktif, pilih **Ubah kategori**. Perubahan nama atau slug tidak mengubah relasi kategori-produk. Atur pilihan kategori induk untuk memindahkan kategori antara root dan child.

- Kategori root dapat dipindahkan menjadi child jika memilih kategori root lain sebagai parent dan kategori itu sendiri tidak memiliki child.
- Kategori child dapat dipindahkan ke parent root lain atau dijadikan root dengan mengosongkan parent.
- Kategori yang memiliki child, termasuk child yang sudah soft-deleted, harus tetap menjadi root dan tidak dapat dipindahkan menjadi child.
- Struktur hanya satu tingkat: parent tidak boleh menjadi child dari parent lain.

## 4. Menghubungkan kategori dengan produk

Relasi produk dikelola dari form **Products** saat membuat atau mengedit produk, bukan dari halaman kategori. Pada field kategori, cari lalu pilih satu atau beberapa kategori. Pilihan tampil sebagai tag; klik tombol silang pada tag untuk melepaskan pilihan. Kategori boleh dikosongkan.

User perlu permission `product-categories.view` agar field ini dapat digunakan. Tanpa permission tersebut, user tetap dapat mengubah field produk lainnya dan relasi kategori yang sudah ada tidak diubah. Produk dapat terhubung ke banyak kategori, dan kategori dapat memiliki banyak produk.

Pada halaman detail kategori, bagian **Produk terkait** menampilkan produk yang terhubung. Pilih **Detail produk** untuk membuka produk; tautan tersebut memerlukan permission `products.view`.

## 5. Membaca detail kategori

Halaman detail menampilkan nama, slug, parent, waktu dibuat, waktu diperbarui, dan waktu dihapus. Untuk kategori root, tautan kategori child ditampilkan. Kategori aktif menyediakan tombol ubah dan, jika diizinkan, hapus.

Bagian produk terkait dan audit kategori memiliki pagination masing-masing. Pada kategori yang telah dihapus, halaman menampilkan pemberitahuan bahwa relasi yang dilepas tidak dipulihkan otomatis; tindakan ubah dan hapus tidak lagi ditampilkan.

## 6. Menghapus kategori

Dari detail kategori aktif, pilih **Hapus kategori** lalu konfirmasi dialog browser. Penghapusan adalah soft delete. Sebelum menghapus, aplikasi:

- melepas seluruh relasi produk dari kategori;
- jika kategori adalah child, melepas relasinya ke parent;
- jika kategori adalah parent, mengubah semua child menjadi root, termasuk child yang sudah dihapus;
- mencatat perubahan relasi dan penghapusan pada audit.

Penghapusan tidak meminta alasan tertulis. Relasi produk dan parent-child yang dilepas tidak disambungkan kembali saat kategori dipulihkan.

## 7. Memulihkan kategori

Pada daftar, pilih **Hanya terhapus** atau **Semua termasuk terhapus**, buka detail kategori, lalu pilih **Pulihkan kategori**. Tindakan memerlukan permission `product-categories.restore` dan memulihkan record kategori saja. Produk yang sebelumnya terkait tidak otomatis ditautkan kembali; parent-child yang sebelumnya dilepas juga tidak dipulihkan.

## 8. Membaca audit kategori

Pada daftar kategori, pilih **Audit log** untuk melihat catatan seluruh kategori. Audit per kategori juga tersedia pada bagian bawah halaman detail. Riwayat mencakup waktu, nama kategori bila masih tersedia, event, pelaku, dan metadata.

Gunakan pencarian audit global untuk mencocokkan teks event atau nama kategori. Hasil menggunakan pagination 20 catatan. Pencarian memangkas spasi awal/akhir dan tidak memiliki validasi panjang server khusus. Detail metadata dapat dibuka melalui **Lihat**.

Event yang tercatat meliputi create, update, perubahan parent, delete, restore, dan perubahan relasi produk. Tindakan kategori tidak memerlukan alasan. Jika parent dihapus, perubahan parent pada setiap child juga dicatat.

## Validasi form kategori

Aturan validasi berikut diterapkan server pada create dan update.

| Field | Aturan |
| --- | --- |
| Nama (`name`) | Wajib, teks maksimal 255 karakter, harus unik. Saat mengedit, nama kategori itu sendiri boleh dipertahankan. Nama kategori terhapus tetap dianggap sudah digunakan. |
| Slug (`slug`) | Opsional, maksimal 255 karakter setelah dinormalisasi, harus unik. Nilai yang diisi diubah menjadi format slug; jika kosong, slug dibuat dari nama. Slug kategori terhapus juga dianggap sudah digunakan. |
| Kategori induk (`parent_id`) | Opsional/null. Jika diisi harus integer dan menunjuk kategori aktif yang merupakan root (tidak memiliki parent). Kategori tidak dapat menjadi parent bagi dirinya sendiri. |

Validasi hierarki tambahan pada update: kategori yang memiliki child (termasuk child terhapus) tidak dapat diberi `parent_id`. Pesan validasinya: kategori dengan child tidak bisa dipindahkan menjadi kategori child lain.

Slug otomatis dihasilkan dari nama dan diberi akhiran angka bila sudah digunakan, misalnya `elektronik`, `elektronik-2`. Nilai slug manual dinormalisasi terlebih dahulu, sehingga spasi dan karakter khusus diubah menjadi format slug sebelum pemeriksaan batas panjang dan keunikan.

## Validasi pilihan kategori pada form produk

Saat kategori dikirim dari form produk, server menerima `categories` sebagai daftar opsional. Setiap pilihan harus berupa integer dan harus menunjuk kategori yang belum soft-deleted. Pilihan satu kategori yang sudah dihapus atau ID yang tidak valid membuat penyimpanan produk ditolak. Jika user tidak memiliki permission `product-categories.view`, field kategori tidak dapat dikirim; permintaan yang mencoba mengirimkannya ditolak dengan status 403.

## Permission fitur

- `product-categories.view`: daftar, detail, dan audit.
- `product-categories.create`: membuat kategori.
- `product-categories.update`: mengubah kategori.
- `product-categories.delete`: soft delete kategori.
- `product-categories.restore`: memulihkan kategori terhapus.

Permission diberikan langsung kepada user. Super-admin menerima semua permission kategori dari seeder proyek.

---

© 2026 Quraisenterprise. All rights reserved.
