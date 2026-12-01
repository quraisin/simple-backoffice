# Authentication dan Authorization — Dokumentasi Teknis

Status: Selesai

## Ringkasan

Authentication menggunakan guard `web` dan session Laravel. Halaman login dibuat khusus dengan Blade. Authorization memakai Spatie Laravel Permission v7: role default disediakan, sedangkan permission akses diberikan langsung pada user.

## Route

| Method | Path | Middleware | Fungsi |
| --- | --- | --- | --- |
| GET | `/` | — | Arahkan ke dashboard jika sudah login, selain itu ke login |
| GET | `/login` | `guest` | Tampilkan form login |
| POST | `/login` | `guest` | Validasi kredensial dan buat sesi |
| GET | `/dashboard` | `auth`, `permission:dashboard.access` | Tampilkan landing dashboard |
| POST | `/logout` | `auth` | Logout, invalidasi sesi, dan kembali ke login |

Login mengembalikan pengguna ke URL intended Laravel jika ada, atau `/dashboard`. Permintaan berulang yang gagal dibatasi lima percobaan per email dan IP selama satu menit.

## Authorization

- Middleware alias `permission` didaftarkan di `bootstrap/app.php`.
- Role `super-admin` dan `admin` dibuat oleh `DatabaseSeeder` dengan guard `web`.
- Permission `dashboard.access` dibuat dan diberikan langsung ke akun superadmin. Role tidak otomatis memberi permission.
- User lain harus menerima permission langsung sebelum dapat membuka dashboard.
- Spatie menyimpan role dan permission di tabel migration resminya.

## Akun awal

`DatabaseSeeder` secara idempotent membuat akun `superadmin@admin.com` dengan password awal yang ditentukan, role `super-admin`, dan permission `dashboard.access`. Pembuatan akun menggunakan `firstOrCreate`, sehingga proses seeding ulang tidak mengganti password atau data profil akun yang sudah ada. Role dan permission disinkronkan/diberikan tanpa duplikasi.

Jalankan migration dan seeder di lingkungan aplikasi:

```sh
php artisan migrate --seed
```

## Session dan keamanan login

- Session lifetime disetel ke 30 menit di `.env.example`, `.env`, dan nilai fallback konfigurasi session.
- Laravel memperbarui masa berlaku session berdasarkan aktivitas request. Sesi yang kedaluwarsa harus login kembali.
- Login memvalidasi email dan password, menggunakan `Auth::attempt`, membatasi percobaan gagal, lalu meregenerasi session ID.
- Logout menghapus autentikasi, menginvalidasi session, meregenerasi token CSRF, lalu redirect ke `/login`.
- Form login dan logout memakai token CSRF.
- Login menolak akun dengan `is_active = false`; middleware `active.admin` mengakhiri sesi user yang dinonaktifkan saat request terlindungi berikutnya.

## Tampilan

- `resources/views/auth/login.blade.php` berisi tampilan login dark/night responsif tanpa ketergantungan asset build.
- `resources/views/dashboard.blade.php` merender dashboard operasional dark/night. Detail fitur dan agregasinya dijelaskan di [Dashboard Features — Technical Documentation](dashboard-features-technical.md).
- Halaman starter `welcome.blade.php` dihapus dan root diarahkan sesuai status autentikasi.

## Dependency dan konfigurasi

- Composer dependency: `spatie/laravel-permission` `^7.0`.
- Config Spatie berada di `config/permission.php`.
- Migration tabel Spatie berada di `database/migrations/2026_11_25_105328_create_permission_tables.php`.

## Batasan saat ini

- Registrasi, lupa/reset password, verifikasi email, dan profil admin dikerjakan pada fitur Admin Management.
- Role `admin` tersedia, namun belum ada permission yang ditetapkan untuknya.
- Konten analitik dashboard mencakup kartu ringkasan, daftar terbaru, grafik, dan filter. Implementasi dicatat di [Dashboard Features — Technical Documentation](dashboard-features-technical.md).

---

© 2026 Quraisenterprise. All rights reserved.
