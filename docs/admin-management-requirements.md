# Admin Management — Requirements

Status: Selesai — requirement final

## Tujuan

Mengelola akun admin yang dapat masuk ke dashboard, termasuk profil admin dan authorization per user.

## Requirement yang sudah ditentukan

- Admin Management dikerjakan setelah Authentication dan Authorization sesuai urutan roadmap proyek.
- Authentication saat ini memakai email sebagai satu-satunya identifier.
- Registrasi, reset password, dan profil lengkap admin ditangani dalam fitur ini.
- Role default `super-admin` dan `admin` sudah disiapkan.
- Permission diberikan langsung kepada user, bukan kepada role.
- User harus terautentikasi dan memiliki authorization yang sesuai untuk mengakses dashboard.

## Keputusan requirement

- Super-admin dapat melihat daftar/detail, membuat, mengubah, mengaktifkan/menonaktifkan, menghapus, memverifikasi, serta mengubah/reset password admin dan mengelola role/permission assignment.
- Admin tidak dapat mengakses Admin Management. Admin dapat mengubah password sendiri melalui halaman profil.
- Profil hanya menyimpan nama dan email selain kredensial yang sudah ada.
- Password akun baru ditentukan oleh pembuat akun. Tidak ada email reset/verifikasi yang dikirim.
- Super-admin memverifikasi admin secara manual.
- Admin dapat dinonaktifkan; akun nonaktif tidak bisa login dan sesi aktifnya ditolak pada request berikutnya.
- Aksi aktif/nonaktif admin hanya tersedia dari halaman detail admin.
- Hanya super-admin yang dapat mengelola role dan permission assignment.
- Permission ditampilkan dalam grup fitur dan aksi CRUD. Katalog awal meliputi Dashboard, Admin Management, Product Management, Product Category Management, Cart Management, dan Orders Management. Aksi khusus admin meliputi aktivasi, verifikasi, dan reset password.
- Tindakan nonaktifkan memakai modal yang menampilkan detail admin, pertanyaan konfirmasi, dan kolom alasan. Simpan actor dan alasan dalam audit; tidak memerlukan input teks `YA`.
- Halaman detail admin menampilkan waktu login terakhir.
- Daftar mendukung pencarian, filter status, pengurutan, dan pagination. Kolom: nama, email, tanggal dibuat, status.
- Audit log mencatat perubahan akun, status, verifikasi, password, role, dan permission beserta pelaku, target, waktu, serta alasan bila diberikan.
- Tindakan penting meminta konfirmasi dan/atau alasan.
- Form Create dan Update tidak meminta Alasan Pencatatan; alasan pada audit kedua aksi tersebut bersifat opsional dan dapat disimpan sebagai `null`.
- Create menerima nama, email unik, password yang ditentukan pembuat akun, satu role (`admin` atau `super-admin`), dan pilihan permission langsung. Profil hanya berisi nama dan email; status/verifikasi/login terakhir adalah field operasional.
- Update dapat mengubah nama, email, satu role, dan permission langsung. Password admin diubah melalui tindakan reset khusus, bukan form Update.
- Password akun baru, reset oleh super-admin, dan ganti password sendiri mensyaratkan minimal 8 karakter dan konfirmasi password. Ganti password sendiri juga memerlukan password saat ini.
- Daftar memakai pencarian nama/email, filter status aktif/nonaktif, sort nama/email/status/tanggal dibuat, dan pagination.
- Status verifikasi menggunakan `email_verified_at`; tidak ada pengiriman email. Verifikasi bukan syarat login; login ditentukan status aktif dan kredensial.
- Penghapusan permanen dikonfirmasi dengan teks `HAPUS` serta alasan wajib.

## Asumsi perlindungan akun

- Akun tidak dapat menonaktifkan atau menghapus dirinya sendiri.
- Super-admin aktif terakhir tidak dapat dinonaktifkan atau dihapus agar akses pengelolaan tidak hilang.
- Akun superadmin utama dapat dikelola dengan aturan yang sama selama tidak melanggar perlindungan di atas.
- Penghapusan meminta konfirmasi dan dicatat di audit; soft delete belum diminta sehingga penghapusan bersifat permanen.

## Batasan

- Model akun menggunakan tabel `users` yang sudah ada.
- Katalog permission fitur lain disiapkan sekarang, lalu dapat diperluas saat fitur terkait mulai dikerjakan.
- Audit log tidak menyimpan nilai password. Akun yang dihapus tidak dapat dipulihkan dari fitur ini.

## Catatan implementasi

- Status aktif disimpan pada `users.is_active`; verifikasi manual menggunakan `email_verified_at` Laravel.
- Daftar admin menampilkan nama, email, role, status, dan tanggal dibuat; pencarian, filter status, pengurutan, dan pagination tersedia.
- Aksi aktif/nonaktif hanya ditampilkan pada detail admin, bukan pada daftar atau form edit.
- Admin nonaktif ditolak saat login dan sesi yang masih aktif diinvalidasi pada request berikutnya.
- Role dan direct permission dapat dipilih pada form create/edit oleh super-admin.
- Audit log tersedia sebagai daftar global dan riwayat per admin.
- Field alasan di tabel audit bersifat nullable; alasan Create/Update boleh kosong.
- Waktu login terakhir disimpan pada `users.last_login_at` dan diperbarui setelah login berhasil.
- Waktu login terakhir ditampilkan menggunakan zona waktu Jakarta (`Asia/Jakarta`).
- Alasan wajib untuk aktivasi/nonaktivasi, verifikasi, reset password, dan penghapusan; perubahan Create/Update serta penggantian password sendiri dapat dicatat tanpa alasan.
- Permission per fitur tersedia untuk Dashboard, Admin Management, Product Management, Product Category Management, Cart Management, dan Orders Management. Akses Admin Management sendiri dibatasi pada role `super-admin`.

Implementasi selesai dan dirinci dalam [dokumentasi teknis Admin Management](admin-management-technical.md). Perubahan berikutnya pada requirement dicatat pada riwayat dan diselaraskan dengan dokumentasi teknis.

## Riwayat perubahan

- 2026-11-25: Requirement dilengkapi dari jawaban pengguna. Asumsi proteksi super-admin terakhir, self-disable, audit penghapusan, dan hard delete dicatat sebagai aturan implementasi tahap ini.
- 2026-11-25: Diperbarui: input teks konfirmasi `YA` di modal nonaktif dihilangkan dan detail admin menampilkan waktu login terakhir.
- 2026-11-25: Zona waktu aplikasi ditetapkan ke `Asia/Jakarta` agar waktu login terakhir sesuai waktu Jakarta.
- 2026-11-25: Input Alasan Pencatatan dihapus dari Create/Update; reason validasi dan penyimpanan audit dibuat opsional. Kolom `admin_audits.reason` sudah nullable.

---

© 2026 Quraisenterprise. All rights reserved.
