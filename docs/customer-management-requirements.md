# Customer Management — Requirements

Status: Selesai — implementasi dan dokumentasi teknis tersedia

## Tujuan dan cakupan

Mengelola data kontak customer yang dipakai Cart Management dan disalin sebagai snapshot oleh Orders Management. Customer bukan akun login dan tidak dapat mengakses dashboard. Operasi dikelola admin melalui dashboard backoffice.

## Data dan integrasi

- Field customer: nama, email, nomor telepon, timestamps, dan `deleted_at`.
- Nama, email, dan nomor telepon wajib. Email unik, termasuk untuk data soft-deleted, sehingga restore tidak mengubah identitas atau menimbulkan duplikasi.
- Customer tidak mempunyai status aktif/nonaktif; soft delete menentukan ketersediaan untuk cart baru.
- Customer terhubung ke banyak cart. Cart lama tetap menampilkan customer soft-deleted.
- Orders menyimpan snapshot nama/email/telepon pada checkout; perubahan atau penghapusan customer tidak mengubah histori order.
- Penghapusan customer menggunakan soft delete. Cart dan order tidak dihapus, dan customer yang dihapus tidak dapat dipilih untuk cart baru. Restore mengembalikan ketersediaan customer.

## Operasi dan daftar

- Daftar, pencarian, tambah, detail, ubah, soft delete, restore, dan Audit Logs.
- Pencarian mencakup nama, email, serta nomor telepon.
- Cakupan daftar: customer tersedia, hanya terhapus, atau semua termasuk terhapus.
- Daftar menampilkan nama, email, nomor telepon, jumlah cart, dan tautan detail.
- Daftar diurutkan berdasarkan waktu dibuat terbaru ke terlama; ID menjadi pemecah urutan jika timestamp sama. Pagination default 10 customer.
- Detail customer memiliki tab Cart, Riwayat order, dan Audit. Riwayat order memuat nomor/tanggal/status/total serta tautan detail transaksi bagi user yang memiliki `orders.view`.
- Tidak ada import/export, hard delete, merge customer, atau pengelolaan akun customer pada tahap ini.

## Authorization dan audit

- Semua halaman memakai autentikasi admin (`auth`, `active.admin`) dan permission Spatie yang diberikan langsung kepada user.
- Permission: `customers.view`, `customers.create`, `customers.update`, `customers.delete`, dan `customers.restore`.
- Super-admin menerima semua permission Customer melalui seeder proyek.
- Audit permanen mencatat `customer.created`, `customer.updated`, `customer.deleted`, dan `customer.restored`, termasuk actor, waktu, snapshot perubahan, serta cart yang sudah terhubung ketika customer dihapus.
- Audit tetap tersedia setelah customer dihapus. Penghapusan admin membuat referensi actor null; referensi customer tetap disimpan melalui ID permanen.
- Tidak diperlukan alasan untuk perubahan customer.

## UI

- Mengikuti tema dark/night dan pola halaman dashboard yang ada.
- Form customer berisi nama, email, dan nomor telepon.
- Penghapusan meminta konfirmasi browser; restore dilakukan dari detail customer yang terhapus.

## Riwayat perubahan

- 2026-11-30: Customer Management ditambahkan ke roadmap; requirement dirumuskan dari model customer dan integrasi Cart/Orders yang telah tersedia.
- 2026-11-30: Implementasi daftar, CRUD, soft delete/restore, audit, authorization, integrasi cart, dan dokumentasi teknis diselesaikan.
- 2026-11-30: Daftar ditetapkan/diimplementasikan dengan urutan customer terbaru lebih dulu; detail dilengkapi tab riwayat order dan audit.

---

© 2026 Quraisenterprise. All rights reserved.
