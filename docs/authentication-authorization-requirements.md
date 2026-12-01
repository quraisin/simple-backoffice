# Authentication dan Authorization — Requirements

Status: Disetujui untuk implementasi

## Tujuan

Menyediakan autentikasi admin dan dasar otorisasi untuk dashboard backoffice.

## Requirement yang sudah ditentukan

- Stack proyek: Laravel 13, PHP 8.3, PostgreSQL, Blade, Livewire, Reverb/WebSocket, dan Spatie Laravel Permission.
- Menghapus halaman, route, dan tampilan Blade autentikasi bawaan Laravel yang tidak dipakai.
- Membuat halaman autentikasi baru dengan gaya sederhana dan profesional.
- Menyediakan akun superadmin melalui seeder:
  - Email: `superadmin@admin.com`
  - Password awal: `behemoth140191`
- Implementasi dikerjakan bertahap per fitur.
- Requirement fitur didokumentasikan dan diperbarui setiap ada perubahan.
- Setelah fitur selesai, dibuat dokumentasi teknis.

## Keputusan requirement

- Login saja pada tahap Authentication; registrasi, reset password, verifikasi, dan profil lengkap admin masuk ke fitur Admin Management.
- Email menjadi satu-satunya identifier login.
- Setelah login, admin menuju dashboard atau halaman terakhir yang dituju sebelum sesi berakhir karena idle.
- Sesi berakhir setelah 30 menit idle. Setelah logout, admin menuju halaman login dan semua halaman terlindungi memerlukan sesi baru.
- Role default: `super-admin` dan `admin`.
- Permission ditempel langsung ke user, bukan ke role.
- Dashboard memerlukan autentikasi dan otorisasi.
- Akun admin nonaktif tidak dapat login; sesi yang tersisa harus dihentikan oleh middleware pada request berikutnya.
- Seeder superadmin harus idempotent.
- Tampilan login dan dashboard sederhana, profesional, responsif, dengan tema dark/night dan tanpa branding khusus pada tahap ini.

## Batasan tahap ini

- Fitur yang sedang direncanakan hanya Authentication dan Authorization.
- Manajemen admin, produk, kategori, cart, order, serta UI dashboard operasional dikerjakan pada tahap terpisah.
- Tampilan visual akan dibuat khusus untuk halaman autentikasi; detail logo, warna merek, dan aset belum ditentukan.

## Kebijakan implementasi

- Login memakai session web Laravel, validasi email/password, regenerasi session saat login, dan invalidasi session serta token CSRF saat logout.
- Route dashboard dikunci dengan middleware autentikasi dan permission `dashboard.access` yang diberikan langsung kepada user. Role tidak memberikan permission secara otomatis.
- Seeder membuat role `super-admin` dan `admin`; akun awal memperoleh role `super-admin`.
- Redirect intended Laravel mengembalikan admin ke halaman terakhir yang diminta setelah login.

## Riwayat perubahan

- 2026-11-25: Requirement diperbarui berdasarkan jawaban pengguna: login saja, session idle 30 menit, role super-admin/admin, permission ditempel langsung ke user, dan dashboard memerlukan autentikasi serta otorisasi.
- 2026-11-25: Tema tampilan login dan dashboard diubah dari tema terang menjadi dark/night.

---

© 2026 Quraisenterprise. All rights reserved.
