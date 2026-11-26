# Session Handoff — Simple Backoffice

Tanggal: 2026-11-26 (Asia/Jakarta)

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
5. Cart Management — berikutnya; draft requirement ada di `cart-management-requirements.md`.
6. Orders Management — menunggu Cart Management.

## Konteks fitur yang sudah selesai

- Authentication/Admin Management punya requirements dan technical docs tersendiri, dark UI, session timeout 30 menit, direct permissions, audit, dan timezone Jakarta.
- Product Management mencakup CRUD, soft delete/restore, CSV, gambar produk, stok ledger/audit, dan produk boleh tanpa kategori.
- Product Category Management memakai relasi many-to-many dengan struktur parent-child satu tingkat, audit, soft delete, dan kategori dapat dilepas dari produk. Requirements dan technical docs sudah final.
- Form produk menggunakan searchable tag multi-select kategori, dengan native `<select multiple>` sebagai fallback dan sumber nilai form.
- Seeder kategori menghasilkan 12 kategori (3 parent + 9 child) dan menautkan produk yang ada ke minimal dua kategori. Migration dan seeder telah dijalankan pada database lokal.
- Aturan produk untuk Cart/Orders: inactive/soft-deleted product dapat dirender pada cart/order lama, tetapi checkout harus menolak; stok berubah ketika order melalui `ProductStockService`.
- Tarif pajak 11% belum diputuskan; pembahasannya ditunda ke fitur Cart/Orders.

## Lanjutkan dari sini

Baca `cart-management-requirements.md`, minta pengguna melengkapi keputusan yang masih terbuka, dokumentasikan jawabannya, lalu implementasikan Cart Management. Jangan mulai implementasi sampai keputusan requirement yang memengaruhi skema dan alur cart sudah cukup jelas.

## Catatan workspace

Perubahan aplikasi dan dokumentasi berada di workspace repository. Jangan menghapus atau mereset perubahan yang sudah ada tanpa instruksi pengguna.
