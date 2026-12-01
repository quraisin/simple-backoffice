# Admin Management — Dokumentasi Teknis

Status: Selesai — dokumentasi implementasi final

## Ringkasan

Admin Management menyediakan daftar/detail dan CRUD akun admin, status aktif, verifikasi manual, penggantian password, assignment role dan permission langsung, serta audit log. Semua route di bawah `/admin-management` memerlukan autentikasi, akun aktif, dan role `super-admin`. Admin biasa dapat mengganti password sendiri di profil, tetapi tidak memiliki akses ke Admin Management.

## Route

| Method | Path | Fungsi |
| --- | --- | --- |
| Method | Path | Fungsi dan aturan |
| --- | --- | --- |
| GET | `/admin-management` | Daftar 15 akun per halaman; cari nama/email, filter aktif/nonaktif, urut nama/email/status/tanggal dibuat |
| GET | `/admin-management/create` | Form pembuatan admin |
| POST | `/admin-management` | Buat admin dengan role dan permission langsung |
| GET | `/admin-management/audit` | Audit global; pencarian pelaku/target dan filter event, 20 catatan per halaman |
| GET | `/admin-management/{user}` | Detail admin, waktu login terakhir, tindakan, permission, dan audit target |
| GET | `/admin-management/{user}/edit` | Form ubah nama/email, role, permission langsung |
| PUT | `/admin-management/{user}` | Simpan perubahan admin |
| PATCH | `/admin-management/{user}/status` | Aktifkan/nonaktifkan dengan alasan wajib dan konfirmasi server-side |
| POST | `/admin-management/{user}/verify` | Tandai `email_verified_at` manual; perlu alasan |
| PUT | `/admin-management/{user}/password` | Reset password oleh super-admin; perlu alasan |
| DELETE | `/admin-management/{user}/destroy` | Hapus permanen; perlu alasan dan teks konfirmasi `HAPUS` |
| GET | `/profile` | Tampilkan profil dan form ubah password |
| PUT | `/profile/password` | Ganti password sendiri dengan verifikasi password saat ini |

Route profil hanya memerlukan autentikasi dan status aktif. Admin biasa tidak dapat membuka route Admin Management.

## Model dan database

- Migration `2026_11_25_110000_add_admin_management_fields_and_audits.php` menambahkan `users.is_active` dengan default `true` serta tabel `admin_audits`.
- Migration `2026_11_25_120000_add_last_login_at_to_users_table.php` menambahkan `users.last_login_at` yang nullable.
- `email_verified_at` yang sudah ada dipakai untuk status verifikasi manual; tidak ada pengiriman email.
- `admin_audits` menyimpan actor, target, event, alasan, metadata JSON, dan timestamp. Referensi actor/target menjadi null saat user dihapus sehingga riwayat audit tetap tersimpan.
- `admin_audits.reason` nullable; migration sudah membolehkan `NULL`, sehingga Create/Update tanpa alasan tidak memerlukan migration tambahan.
- Nilai `last_login_at` untuk user yang sudah ada tetap null sampai user berhasil login setelah migration diterapkan.
- Password disimpan melalui hashed cast pada `User`; log tidak menyimpan password.

Jalankan migration dan seeder setelah konfigurasi database siap:

```sh
php artisan migrate --seed
```

## Role dan permission

- Katalog `App\Support\PermissionCatalog` mengelompokkan permission Dashboard, Admin Management, Product Management, Product Category Management, Cart Management, dan Orders Management.
- Seeder membuat permission CRUD per fitur, ditambah aktivasi, verifikasi, dan reset password untuk Admin Management.
- Form create/edit memastikan semua permission katalog ada di database sebelum memanggil Spatie `syncPermissions`. Katalog dibaca dari database dengan `firstOrCreate`, dan cache PermissionRegistrar dibersihkan sebelum serta sesudah sinkronisasi agar daftar permission yang stale tidak memicu insert duplikat.
- Assignment role dan permission dilakukan langsung pada user melalui Spatie Laravel Permission. Role tidak mewariskan permission.
- Role assignment yang didukung untuk admin adalah `admin` atau `super-admin`; hanya super-admin dapat mengelolanya.

| Grup | Nama permission |
| --- | --- |
| Dashboard | `dashboard.access` |
| Admin Management | `admin-management.view`, `admin-management.create`, `admin-management.update`, `admin-management.delete`, `admin-management.activate`, `admin-management.deactivate`, `admin-management.verify`, `admin-management.reset-password` |
| Product Management | `products.view`, `.create`, `.update`, `.delete`, `.import`, `.export`, `.stock-adjust` |
| Product Category Management | `product-categories.view`, `.create`, `.update`, `.delete`, `.restore` |
| Cart Management | `carts.view`, `.create`, `.update`, `.delete` |
| Orders Management | `orders.view`, `.create`, `.update`, `.cancel` |

Admin Management sendiri dilindungi middleware role `super-admin`; permission grup admin-management tersedia sebagai assignment langsung untuk pemakaian authorization berikutnya. Role tidak memberikan permission secara otomatis.

## Validasi form

- Create: nama wajib maksimal 255 karakter; email wajib dan unik; password wajib minimal 8 karakter dengan konfirmasi; role dibatasi ke `admin`/`super-admin`; permission hanya boleh berasal dari katalog. Alasan opsional.
- Update: validasi nama/email/role/permission yang sama, email unik kecuali untuk user yang sedang diedit. Alasan opsional.
- Status: status boolean, alasan wajib minimal 5 karakter, token konfirmasi tersembunyi bernilai `YA`. Modal tidak menampilkan input teks YA; penonaktifan hanya tersedia dari detail admin.
- Verifikasi: alasan wajib minimal 5 karakter dan token konfirmasi tersembunyi bernilai `YA`; tidak mengirim email.
- Reset password: password baru wajib minimal 8 karakter dan cocok dengan konfirmasi; alasan wajib minimal 5 karakter.
- Penghapusan: alasan wajib minimal 5 karakter dan admin harus mengetik `HAPUS`.
- Ganti password sendiri: password saat ini harus benar; password baru minimal 8 karakter dan cocok dengan konfirmasi.

## Status dan perlindungan akun

- `EnsureAdminIsActive` memeriksa user pada setiap route terlindungi. Jika akun telah nonaktif, middleware logout, invalidate session, regenerasi token CSRF, dan redirect ke login.
- Login juga mensyaratkan `is_active = true`.
- Setelah login berhasil, `AuthenticatedSessionController` mengisi `users.last_login_at`; halaman detail menampilkan waktu tersebut atau status “Belum pernah login”.
- Zona waktu aplikasi memakai `APP_TIMEZONE=Asia/Jakarta` (default config juga `Asia/Jakarta`), sehingga `now()` dan format timestamp halaman detail menggunakan waktu Jakarta.
- Akun tidak dapat menonaktifkan atau menghapus dirinya sendiri.
- Super-admin aktif terakhir tidak dapat dinonaktifkan, dihapus, atau diturunkan role-nya.
- Status nonaktif meminta alasan dan modal berisi nama/email serta pertanyaan konfirmasi. Form mengirim nilai konfirmasi tersembunyi yang divalidasi server; tidak ada input teks `YA` untuk admin.
- Kontrol aktif/nonaktif hanya dirender di halaman detail admin; daftar dan form edit tidak menyediakan aksi status.
- Penghapusan adalah hard delete dengan konfirmasi teks `HAPUS`; audit event dan data target disimpan sebelum akun dihapus.

## Audit event

Audit mencatat `admin.created`, `admin.updated`, `admin.roles_updated`, `admin.permissions_updated`, `admin.activated`, `admin.deactivated`, `admin.verified`, `admin.password_reset`, `admin.own_password_changed`, dan `admin.deleted`. Setiap event menyimpan actor dan target bila tersedia. Kolom `admin_audits.reason` nullable. Create dan Update tidak meminta alasan; event tersebut menyimpan `null` bila alasan tidak disediakan. Alasan tetap diwajibkan untuk aktivasi/nonaktivasi, verifikasi, reset password, dan penghapusan. Penggantian password sendiri tidak memerlukan alasan. Password tidak pernah dimasukkan ke metadata audit.

Audit dapat dibaca oleh super-admin melalui `/admin-management/audit` atau bagian Audit Log pada detail admin.

## File utama

- `routes/web.php` — deklarasi route dan middleware route group.
- `bootstrap/app.php` — alias middleware `active.admin`, `role`, dan `permission`.
- `app/Models/User.php` — role/permission Spatie, status aktif, dan cast login terakhir.
- `app/Models/AdminAudit.php` — model event audit dan relasi actor/target.
- `app/Http/Controllers/AdminManagementController.php`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — memvalidasi status aktif dan memperbarui `last_login_at` saat login sukses.
- `app/Http/Middleware/EnsureAdminIsActive.php`
- `app/Services/AdminAuditLogger.php`
- `app/Support/PermissionCatalog.php`
- `database/seeders/DatabaseSeeder.php` — role, permission katalog, dan akun superadmin.
- `database/migrations/2026_11_25_110000_add_admin_management_fields_and_audits.php`
- `database/migrations/2026_11_25_120000_add_last_login_at_to_users_table.php`
- `resources/views/admin-management/`
- `resources/views/layouts/admin.blade.php`
- `resources/views/profile/edit.blade.php`

UI fitur ini menggunakan route/controller Laravel dan Blade server-rendered. View memakai layout dark/night bersama dashboard.

---

© 2026 Quraisenterprise. All rights reserved.
