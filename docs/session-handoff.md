# Session Handoff — Simple Backoffice

Tanggal pembaruan: 2026-11-30 (Asia/Jakarta)

## Instruksi kerja proyek

- Stack: Laravel 13, PHP 8.3, PostgreSQL, Blade/Livewire, Laravel Reverb/WebSocket, Spatie Laravel Permission.
- Tema aplikasi dark/night; timezone `Asia/Jakarta`.
- Implementasikan fitur roadmap satu per satu.
- Sebelum mengimplementasikan fitur, kumpulkan requirement dan buat/perbarui dokumen requirement. Setiap keputusan baru harus dicatat.
- Setelah fitur selesai, buat technical documentation.
- Permission Spatie diberikan langsung kepada user; super-admin mendapat permission melalui seeder.
- Jangan menjalankan test suite kecuali pengguna memintanya.

## Status roadmap

1. Authentication dan Authorization — selesai.
2. Admin Management — selesai.
3. Product Management — selesai.
4. Product Category Management — selesai.
5. Customer Management — selesai; requirements dan technical docs tersedia. Customer detail memiliki tab Cart, Riwayat order, dan Audit; daftar diurutkan dari customer terbaru.
6. Cart Management — selesai; requirements dan technical docs final.
7. Orders Management — selesai; requirements dan technical docs final tersedia.
8. Dashboard Features — selesai; requirements dan technical docs tersedia.

Dataset historis untuk rentang 20–30 Oktober 2026 sebelumnya dibuat melalui `dashboard:generate-sample-data`: 50 customer, 96 cart, 84 order, dan 207 item order. Perilaku command saat ini telah diubah: hanya membuat 10 customer dengan `created_at` acak dari hari ini sampai tiga bulan sebelumnya. Detail generator ada di dokumentasi teknis Customer Management.

Command `dashboard:generate-orders-sample` membuat 10 order pada 5 customer existing secara acak secara default. Jumlah order dan customer dapat ditentukan dengan opsi `--orders` dan `--customers`; order dibagi merata sebisa mungkin. Panduan command berada di `docs/orders-management-technical.md`.

## Konteks fitur yang sudah selesai

- Authentication/Admin Management punya requirements dan technical docs tersendiri, dark UI, session timeout 30 menit, direct permissions, audit, dan timezone Jakarta.
- Product Management mencakup CRUD, soft delete/restore, CSV, gambar produk, stok ledger/audit, dan produk boleh tanpa kategori.
- Product Category Management memakai relasi many-to-many dengan struktur parent-child satu tingkat, audit, soft delete, dan kategori dapat dilepas dari produk. Requirements dan technical docs sudah final.
- Form produk menggunakan searchable tag multi-select kategori, dengan native `<select multiple>` sebagai fallback dan sumber nilai form.
- Seeder kategori menghasilkan 12 kategori (3 parent + 9 child) dan menautkan produk yang ada ke minimal dua kategori. Migration dan seeder telah dijalankan pada database lokal.
- Aturan produk untuk Cart/Orders: inactive/soft-deleted product dapat dirender pada cart/order lama, tetapi checkout harus menolak; stok berubah ketika order melalui `ProductStockService`.
- Cart memakai pajak 11%; Orders menyimpan pajak 11% sebagai snapshot transaksi IDR.

## Lanjutkan dari sini

Semua fitur roadmap yang tercantum telah selesai. Customer Management merupakan modul master kontak untuk Cart dan Orders. Lihat `customer-management-requirements.md` dan `customer-management-technical.md` untuk detail terbaru; jangan jalankan test suite kecuali pengguna memintanya.

## Catatan workspace

Perubahan aplikasi dan dokumentasi berada di workspace repository. Jangan menghapus atau mereset perubahan yang sudah ada tanpa instruksi pengguna.

---

© 2026 Quraisenterprise. All rights reserved.
