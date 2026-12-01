# Customer Management — Panduan Penggunaan

Customer Management digunakan untuk menyimpan data kontak yang dipakai pada Cart dan Orders. Customer bukan akun login backoffice. Perubahan data master customer tidak mengubah snapshot nama, email, dan telepon yang sudah tersimpan pada order lama.

## 1. Akses dan daftar customer

Buka **Commerce → Customers** atau [daftar Customers](/customers). Daftar menampilkan nama, email, nomor telepon, jumlah cart, dan tautan detail. Hasil menampilkan 10 customer per halaman dan diurutkan dari data terbaru.

1. Masukkan sebagian nama, email, atau nomor telepon di pencarian.
2. Pilih cakupan **Customer tersedia**, **Hanya terhapus**, atau **Semua termasuk terhapus**.
3. Tekan **Terapkan**. Gunakan **Reset** untuk kembali ke daftar customer tersedia.
4. Pilih **Detail** untuk membuka informasi customer beserta Cart, Riwayat order, dan Audit.

Pencarian memangkas spasi awal/akhir, mencocokkan teks pada tiga field, dan tidak membedakan kapitalisasi. Parameter pencarian tidak mempunyai batas panjang server khusus. Nilai `deleted` `only` menampilkan customer terhapus, `all` menyertakan semua, dan nilai lainnya menampilkan customer yang belum dihapus.

## 2. Membuat customer

Pilih **Tambah customer** atau buka [form customer baru](/customers/create). Isi nama, email, dan nomor telepon, lalu pilih **Buat customer**. Setelah berhasil, aplikasi mengarahkan ke halaman detail customer.

Data customer tidak mencakup password, status aktif, atau role. Customer tidak dapat login. Email harus unik di antara customer yang masih ada maupun yang sudah di-soft-delete.

## 3. Mengubah data customer

Dari detail customer yang masih aktif, pilih **Ubah customer**. Perbarui nama, email, atau nomor telepon lalu simpan. Nilai yang tidak berubah tidak menghasilkan event audit baru.

Email customer yang sedang diedit boleh tetap dipakai. Untuk mengganti email dengan alamat customer lain, alamat tersebut harus lebih dulu dibedakan atau dikoreksi pada record yang menggunakan email itu.

## 4. Membaca detail dan riwayat transaksi

Detail menampilkan nama, email, nomor telepon, waktu dibuat, waktu diperbarui, dan waktu dihapus bila tersedia. Gunakan tiga tab untuk berpindah konteks:

- **Cart**: daftar cart customer beserta status, jumlah item, waktu dibuat, dan tautan detail cart. Tab ini tampil sebagai pilihan awal.
- **Riwayat order**: nomor order, tanggal, status, dan total. Tautan detail order hanya dapat digunakan user yang memiliki `orders.view`.
- **Audit**: perubahan profil dan status penghapusan/pemulihan beserta pelaku dan metadata.

Setiap tab memakai pagination sendiri dengan 10 record per halaman dan mempertahankan parameter tab saat berpindah halaman. Tab menerima nilai `carts`, `orders`, dan `audit`; nilai lain kembali menampilkan isi Cart.

Order lama tetap tercantum, termasuk order yang sudah di-soft-delete. Order menyimpan snapshot informasi customer pada saat checkout, jadi mengubah kontak di halaman ini tidak mengubah data transaksi lama.

## 5. Menghapus customer

Dari detail customer aktif, pilih **Hapus customer** lalu setujui dialog konfirmasi browser. Penghapusan adalah soft delete, bukan penghapusan permanen. Tidak ada kolom alasan.

Customer terhapus tidak lagi tersedia untuk cart baru. Cart lama dan order tetap dipertahankan dan dapat ditinjau dari halaman customer terhapus. Penghapusan dicatat pada audit bersama snapshot data customer dan ID cart yang sudah terhubung.

## 6. Memulihkan customer

Pada [daftar Customers](/customers), pilih cakupan **Hanya terhapus** atau **Semua termasuk terhapus**, lalu buka detail customer. Pilih **Pulihkan customer**. Restore memerlukan permission `customers.restore` dan mengembalikan customer ke daftar customer tersedia serta pilihan customer untuk cart baru. Cart, order, dan relasinya tidak dibuat ulang karena tetap dipertahankan selama customer dihapus.

## 7. Audit customer

Pilih **Audit log** pada daftar Customers atau tab Audit pada detail. Audit global dapat dicari dengan event, ID referensi customer, nama, atau email. Hasil diurutkan terbaru dan ditampilkan 20 record per halaman.

Pencarian audit memangkas spasi awal/akhir dan tidak memiliki batas panjang server khusus. Pilih **Lihat** untuk membaca metadata sebelum/sesudah perubahan. Event yang dicatat: `customer.created`, `customer.updated`, `customer.deleted`, dan `customer.restored`. Audit tidak meminta alasan.

## Validasi form customer

Aturan server berikut berlaku pada pembuatan dan perubahan customer.

| Field | Aturan |
| --- | --- |
| Nama (`name`) | Wajib, harus berupa teks, maksimal 255 karakter. Tidak diwajibkan unik. |
| Email (`email`) | Wajib, harus berformat email valid, maksimal 255 karakter, dan unik. Saat edit, email milik customer yang sedang diubah boleh tetap dipakai. Email milik customer terhapus tetap dianggap sudah digunakan. |
| Nomor telepon (`phone_number`) | Wajib, harus berupa teks, maksimal 32 karakter. Tidak ada aturan format nomor atau keunikan tambahan pada validasi aplikasi. |

Jika validasi gagal, aplikasi kembali ke form dengan pesan pada field yang bermasalah dan mempertahankan input sebelumnya. Pemeriksaan unik juga diterapkan pada database, sehingga dua customer tidak dapat menggunakan email yang sama.

## Validasi filter dan tab

Filter dan pencarian daftar/audit tidak menggunakan validasi form khusus atau batas panjang. Pencarian kosong diabaikan setelah spasi dipangkas. Nilai tab detail yang tidak dikenal jatuh kembali ke tab Cart. Operasi delete dan restore tidak menerima field data customer tambahan; delete hanya memerlukan konfirmasi browser, sedangkan restore dilakukan melalui tombol pada detail customer terhapus.

## Permission fitur

- `customers.view`: daftar, detail, dan audit.
- `customers.create`: membuat customer.
- `customers.update`: mengubah customer.
- `customers.delete`: soft delete customer.
- `customers.restore`: memulihkan customer terhapus.

Permission diberikan langsung pada user. Super-admin memperoleh permission Customer melalui seeder proyek.

---

© 2026 Quraisenterprise. All rights reserved.
