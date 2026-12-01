# Product Category Management — Requirements

Status: Selesai — requirement dan implementasi final

## Tujuan

Mengelola kategori produk dan relasi kategori-produk pada dashboard backoffice.

## Baseline

- Product Category Management adalah fitur keempat dalam roadmap, setelah Product Management dan sebelum Cart Management.
- Stack: Laravel 13, PHP 8.3, PostgreSQL, Blade/Livewire, Reverb/WebSocket, dan Spatie Laravel Permission.
- Tampilan mengikuti tema dark/night.
- Produk boleh tanpa kategori dan tetap dapat aktif.
- Relasi kategori-produk many-to-many: produk dapat masuk ke beberapa kategori dan kategori dapat memiliki banyak produk.
- Permission Spatie diberikan langsung kepada user. Super-admin mendapat permission kategori dari seeder.

## Data kategori

- Field: nama wajib dan unik, slug/permalink wajib dan unik, `parent_id` opsional, `created_at`, `updated_at`, dan `deleted_at`.
- Status dan deskripsi tidak digunakan.
- Slug dibuat otomatis dari nama dan dapat diedit selama tetap unik.
- Kategori mendukung satu tingkat parent/child. Parent tidak boleh memiliki parent; kategori child tidak boleh memiliki child; kategori yang memiliki child tidak dapat dipindahkan menjadi child.
- Produk dapat ditautkan ke beberapa kategori melalui searchable tag multi-select pada form create/update produk; kategori terpilih dapat dilepas melalui chip.

## Operasi

- Daftar, pencarian, tambah, detail, ubah, soft delete, dan restore kategori.
- Daftar menampilkan nama, slug, parent, jumlah produk terkait, dan tindakan.
- Pencarian mencakup nama/slug; filter cakupan data membedakan kategori normal, terhapus, atau semua.
- Pagination default 10 kategori.
- Tidak ada import/export kategori yang diminta.

## Penghapusan dan audit

- Penghapusan kategori dilakukan sebagai soft delete.
- Semua relasi kategori-produk dan parent-child pada kategori yang dihapus dilepas. Restore kategori tidak memulihkan relasi yang sudah dilepas.
- Jika kategori parent dihapus, relasi parent dilepas dari semua child (termasuk child soft-deleted) sehingga child menjadi kategori root.
- Audit log mencatat create, update, perubahan parent, delete/restore, dan perubahan relasi produk; tidak memerlukan alasan.

## Seeder

- Sediakan seeder untuk 12 kategori total: 3 kategori parent dan 9 kategori child, masing-masing parent memiliki 3 child.
- Seeder menautkan setiap produk yang ada ke minimal 2 kategori. Seeder aman dijalankan ulang tanpa menggandakan kategori atau relasi.
- Angka "10 generated kategori" pada jawaban awal tidak sesuai dengan permintaan 12 total dan 3 parent × 3 child; interpretasi implementasi yang dipakai adalah 12 total.

## Authorization

- Permission menggunakan namespace `product-categories.*` dan diberikan langsung kepada user.
- Super-admin memperoleh permission kategori melalui seeder proyek.
- Permission kategori di halaman produk digunakan untuk menampilkan dan mengubah relasi kategori; pengguna tanpa akses kategori tetap dapat mengubah data produk lainnya tanpa mengubah relasi yang telah ada.

## Riwayat perubahan

- 2026-11-25: Draft awal dibuat dari baseline proyek dan keputusan relasi pada Product Management.
- 2026-11-26: Requirement diperbarui berdasarkan keputusan pengguna: field tanpa status/deskripsi, parent-child, penghapusan dengan pelepasan relasi, audit, dan seeder kategori serta relasi produk.
- 2026-11-26: Interpretasi jumlah seeder ditetapkan menjadi 12 kategori total (3 parent dan 9 child), mengikuti jumlah eksplisit dan pola 3 child per parent.
- 2026-11-26: Pemilihan kategori pada form produk disederhanakan menjadi native multiple select yang ringkas.
- 2026-11-26: Pemilihan kategori diperbarui menjadi searchable tag multi-select dengan chip dan opsi remove.
- 2026-11-26: Implementasi selesai; dokumentasi teknis dibuat dan roadmap diperbarui ke Cart Management.

Implementasi dijelaskan dalam [dokumentasi teknis Product Category Management](product-category-management-technical.md).

---

© 2026 Quraisenterprise. All rights reserved.
