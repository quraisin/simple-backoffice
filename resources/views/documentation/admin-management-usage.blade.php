<div class="usage-guide" data-usage-guide>
    <p class="eyebrow">Panduan Interaktif · Admin Management</p>
    <h1>Panduan Penggunaan Admin Management</h1>
    <p class="usage-intro">Panduan ini menjelaskan fungsi Admin Management dari pencarian akun sampai audit, termasuk aturan validasi setiap tindakan. Pilih bagian untuk langsung membukanya atau gunakan tombol langkah sebelumnya/berikutnya. Bagian validasi dapat dibuka dan ditutup.</p>
    <div class="usage-callout"><strong>Hak akses:</strong> Seluruh menu Admin Management dilindungi role <code>super-admin</code>. Permission `admin-management.*` yang bisa dipilih di form adalah izin langsung untuk user; izin tersebut tidak menggantikan role middleware yang melindungi menu ini.</div>

    <div class="usage-step-nav" role="tablist" aria-label="Bagian panduan Admin Management">
        <button id="admin-guide-step-1" class="usage-step-button" type="button" role="tab" aria-selected="true" aria-current="step" aria-controls="admin-guide-panel-1" data-usage-step><span>01 · Daftar</span>Cari akun dan buka detail</button>
        <button id="admin-guide-step-2" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-2" data-usage-step><span>02 · Buat akun</span>Profil dan password awal</button>
        <button id="admin-guide-step-3" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-3" data-usage-step><span>03 · Role & akses</span>Ubah profil dan permission</button>
        <button id="admin-guide-step-4" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-4" data-usage-step><span>04 · Status</span>Aktifkan atau nonaktifkan</button>
        <button id="admin-guide-step-5" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-5" data-usage-step><span>05 · Verifikasi</span>Konfirmasi email manual</button>
        <button id="admin-guide-step-6" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-6" data-usage-step><span>06 · Password</span>Reset akun lain atau sendiri</button>
        <button id="admin-guide-step-7" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-7" data-usage-step><span>07 · Hapus</span>Penghapusan permanen</button>
        <button id="admin-guide-step-8" class="usage-step-button" type="button" role="tab" aria-selected="false" aria-controls="admin-guide-panel-8" data-usage-step><span>08 · Audit</span>Telusuri catatan tindakan</button>
    </div>

    <section id="admin-guide-panel-1" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-1" data-usage-panel>
        <h2>1. Daftar akun, pencarian, dan detail</h2>
        <p>Buka <a href="{{ route('admin-management.index') }}">Company Management → Admin Management</a>. Daftar hanya menampilkan akun dengan role `admin` atau `super-admin`. Setiap baris berisi nama, email, role, status, tanggal dibuat, serta tombol <strong>Detail</strong>.</p>
        <ol><li>Masukkan bagian nama atau email pada pencarian.</li><li>Pilih status aktif/nonaktif bila ingin mempersempit hasil.</li><li>Pilih <strong>Terapkan</strong>; gunakan <strong>Reset</strong> untuk mengosongkan filter.</li><li>Pilih judul kolom Nama, Email, Status, atau Dibuat untuk mengurutkan. Klik lagi untuk membalik arah urutan.</li><li>Pilih <strong>Detail</strong> untuk melihat informasi akun dan tindakan yang tersedia.</li></ol>
        <p>Daftar memakai 15 akun per halaman. Halaman detail menampilkan profil, status akun, status verifikasi, role, permission langsung, tanggal dibuat, login terakhir, tindakan akun, dan 10 catatan audit terbaru.</p>
        <details open><summary>Validasi dan perilaku filter daftar</summary><ul><li>Pencarian melakukan pencocokan sebagian pada nama atau email setelah spasi awal/akhir dipangkas. Tidak ada batas panjang server khusus.</li><li>Filter status hanya diterapkan untuk nilai `active` dan `inactive`; nilai lain diabaikan.</li><li>Kolom urut yang diizinkan: `name`, `email`, `created_at`, `is_active`. Nilai sort lain kembali ke `created_at`. Arah `asc` menghasilkan urutan naik; nilai lain menjadi `desc`.</li><li>Daftar hanya menyertakan user dengan role `admin` atau `super-admin`.</li></ul></details>
        <a class="button primary" href="{{ route('admin-management.index') }}">Buka daftar admin</a>
    </section>

    <section id="admin-guide-panel-2" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-2" data-usage-panel hidden>
        <h2>2. Membuat akun admin</h2>
        <p>Pilih <a href="{{ route('admin-management.create') }}">Tambah admin</a>. Isi nama, email, password awal dan konfirmasi, pilih satu role, lalu tentukan permission langsung bila diperlukan. Pilih <strong>Buat admin</strong>. Akun dibuat dalam status aktif; setelah tersimpan, aplikasi membuka detail akun baru.</p>
        <details open><summary>Validasi form pembuatan akun</summary>
            <div class="table-wrap"><table><thead><tr><th>Field</th><th>Validasi server</th></tr></thead><tbody>
                <tr><td>Nama</td><td>Wajib, teks, maksimal 255 karakter.</td></tr>
                <tr><td>Email</td><td>Wajib, format email valid, maksimal 255 karakter, dan unik di antara semua user.</td></tr>
                <tr><td>Password awal</td><td>Wajib berupa teks, minimal 8 karakter.</td></tr>
                <tr><td>Konfirmasi password</td><td>Wajib dan harus sama dengan password awal.</td></tr>
                <tr><td>Role</td><td>Wajib; hanya `admin` atau `super-admin`.</td></tr>
                <tr><td>Permission</td><td>Opsional; jika dikirim harus berupa array. Setiap isinya string nama permission yang ada pada katalog aplikasi.</td></tr>
                <tr><td>Alasan audit</td><td>Opsional; bila diisi harus teks 5–1.000 karakter.</td></tr>
            </tbody></table></div>
        </details>
        <p>Jika email sudah terpakai, gunakan alamat email lain. Jika password dan konfirmasi berbeda, masukkan ulang keduanya. Password tidak ditampilkan lagi setelah akun disimpan.</p>
        <div class="usage-callout">Pembuatan akun tidak mengirim email. Status aktif menentukan apakah akun dapat login; verifikasi email adalah status terpisah dan dapat dikelola manual.</div>
        <a class="button primary" href="{{ route('admin-management.create') }}">Buka form tambah admin</a>
    </section>

    <section id="admin-guide-panel-3" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-3" data-usage-panel hidden>
        <h2>3. Mengubah profil, role, dan permission</h2>
        <p>Dari detail admin, pilih <strong>Ubah admin</strong>. Ubah nama/email, pilih satu role, lalu centang permission langsung yang dibutuhkan. Simpan dengan <strong>Simpan perubahan</strong>. Form edit tidak mengubah password atau status aktif. Target yang dapat diedit harus memiliki role `admin` atau `super-admin`.</p>
        <details open><summary>Validasi form edit</summary>
            <div class="table-wrap"><table><thead><tr><th>Field</th><th>Validasi server</th></tr></thead><tbody>
                <tr><td>Nama</td><td>Wajib, teks, maksimal 255 karakter.</td></tr>
                <tr><td>Email</td><td>Wajib, format email valid, maksimal 255 karakter, dan unik. Email milik akun yang sedang diedit tetap dapat digunakan.</td></tr>
                <tr><td>Role</td><td>Wajib; hanya `admin` atau `super-admin`.</td></tr>
                <tr><td>Permission</td><td>Opsional berupa array; tiap item harus string yang cocok dengan katalog permission. Array kosong atau tidak dikirim menghasilkan tidak ada permission langsung.</td></tr>
                <tr><td>Alasan audit</td><td>Opsional; bila diisi harus teks 5–1.000 karakter.</td></tr>
            </tbody></table></div>
        </details>
        <h3>Permission yang tersedia</h3>
        <p>Permission ditetapkan langsung ke user, tidak diwariskan dari role. Pilih hak sekecil yang dibutuhkan. Katalog saat ini berisi:</p>
        <details><summary>Daftar permission menurut kelompok fitur</summary>
            <ul>
                <li><strong>Dashboard:</strong> `dashboard.access`.</li>
                <li><strong>Admin Management:</strong> `admin-management.view`, `admin-management.create`, `admin-management.update`, `admin-management.delete`, `admin-management.activate`, `admin-management.deactivate`, `admin-management.verify`, `admin-management.reset-password`.</li>
                <li><strong>Product Management:</strong> `products.view`, `products.create`, `products.update`, `products.delete`, `products.import`, `products.export`, `products.stock-adjust`.</li>
                <li><strong>Product Category Management:</strong> `product-categories.view`, `product-categories.create`, `product-categories.update`, `product-categories.delete`, `product-categories.restore`.</li>
                <li><strong>Customer Management:</strong> `customers.view`, `customers.create`, `customers.update`, `customers.delete`, `customers.restore`.</li>
                <li><strong>Cart Management:</strong> `carts.view`, `carts.create`, `carts.update`, `carts.delete`.</li>
                <li><strong>Orders Management:</strong> `orders.view`, `orders.create`, `orders.update`, `orders.cancel`.</li>
            </ul>
        </details>
        <div class="usage-callout">Akses ke menu Admin Management sendiri tetap dibatasi oleh role `super-admin`. Memberi permission `admin-management.*` kepada role `admin` tidak menjadikannya dapat membuka menu ini. Super-admin aktif terakhir juga tidak dapat diturunkan rolenya.</div>
    </section>

    <section id="admin-guide-panel-4" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-4" data-usage-panel hidden>
        <h2>4. Mengaktifkan atau menonaktifkan akun</h2>
        <p>Status diubah dari halaman detail, bukan dari daftar atau form edit. Untuk akun lain yang aktif, pilih <strong>Nonaktifkan</strong>, tulis alasan di modal, lalu konfirmasi. Untuk akun nonaktif, isi alasan pada form <strong>Aktifkan</strong> dan konfirmasi dialog browser. Akun nonaktif tidak dapat login dan sesi yang sedang berjalan ditolak pada request berikutnya.</p>
        <details open><summary>Validasi dan batasan perubahan status</summary><ul>
            <li>`is_active` wajib berupa boolean; nilai yang diterima adalah boolean `true`/`false`, angka `1`/`0`, atau string `"1"`/`"0"`.</li>
            <li>`reason` wajib berupa teks minimal 5 dan maksimal 1.000 karakter.</li>
            <li>`confirmation` wajib tepat bernilai `YA`. UI mengirim token tersembunyi; operator tidak perlu mengetik `YA`.</li>
            <li>Akun yang sedang dipakai tidak dapat dinonaktifkan.</li>
            <li>Super-admin aktif terakhir tidak dapat dinonaktifkan.</li>
            <li>Jika nilai yang dikirim sama dengan status saat ini, data dan audit tidak berubah.</li>
        </ul></details>
        <p>Setiap perubahan yang benar-benar terjadi dicatat sebagai `admin.activated` atau `admin.deactivated`, lengkap dengan pelaku, akun target, status, dan alasan.</p>
    </section>

    <section id="admin-guide-panel-5" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-5" data-usage-panel hidden>
        <h2>5. Memverifikasi email secara manual</h2>
        <p>Jika akun belum terverifikasi, buka detail lalu pilih <strong>Verifikasi admin</strong>. Masukkan alasan dan konfirmasi. Aplikasi mengisi `email_verified_at` saat itu juga; tidak ada email yang dikirim. Status verifikasi ditampilkan terpisah dari status aktif.</p>
        <details open><summary>Validasi verifikasi</summary><ul>
            <li>`reason` wajib berupa teks minimal 5 dan maksimal 1.000 karakter.</li>
            <li>`confirmation` wajib tepat bernilai `YA`; nilai ini dikirim oleh form sebagai field tersembunyi.</li>
            <li>Jika email sudah terverifikasi, aplikasi tidak mengubah timestamp maupun membuat catatan verifikasi baru.</li>
        </ul></details>
        <p>Status verifikasi bukan pengganti status aktif. Akun harus tetap aktif untuk dapat login.</p>
    </section>

    <section id="admin-guide-panel-6" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-6" data-usage-panel hidden>
        <h2>6. Mengubah password admin</h2>
        <h3>Reset password admin lain</h3>
        <p>Pada detail akun, isi password baru, konfirmasi, dan alasan perubahan. Pilih <strong>Perbarui password</strong>, kemudian konfirmasi dialog browser. Reset oleh super-admin tidak meminta password lama milik target.</p>
        <details open><summary>Validasi reset password admin</summary><ul><li>Password wajib berupa teks minimal 8 karakter.</li><li>Konfirmasi wajib sama dengan password baru.</li><li>Alasan wajib berupa teks minimal 5 dan maksimal 1.000 karakter.</li></ul></details>
        <p>Tindakan dicatat sebagai `admin.password_reset`; nilai password tidak disimpan dalam metadata audit.</p>
        <h3>Mengganti password sendiri</h3>
        <p>Pilih <a href="{{ route('profile.edit') }}">Profil</a> → <strong>Ganti password</strong>. Isi password saat ini dan password baru beserta konfirmasinya. Setelah berhasil, sesi diperbarui.</p>
        <details><summary>Validasi ganti password sendiri</summary><ul><li>Password saat ini wajib dan harus cocok dengan kredensial akun yang sedang login.</li><li>Password baru wajib berupa teks minimal 8 karakter.</li><li>Konfirmasi password wajib sama dengan password baru.</li><li>Alasan tidak diminta untuk penggantian password sendiri.</li></ul></details>
    </section>

    <section id="admin-guide-panel-7" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-7" data-usage-panel hidden>
        <h2>7. Menghapus akun secara permanen</h2>
        <p>Di detail admin lain, pilih <strong>Hapus admin</strong>. Tindakan ini hard delete dan tidak dapat dipulihkan melalui menu. Isi alasan, ketik `HAPUS` persis sebagai konfirmasi, lalu kirim form.</p>
        <details open><summary>Validasi dan perlindungan akun</summary><ul>
            <li>`reason` wajib berupa teks minimal 5 dan maksimal 1.000 karakter.</li>
            <li>`confirmation` wajib sama persis dengan `HAPUS` (huruf besar).</li>
            <li>Akun yang sedang dipakai tidak dapat dihapus.</li>
            <li>Super-admin aktif terakhir tidak dapat dihapus.</li>
            <li>Audit `admin.deleted` dibuat sebelum akun dihapus; referensi actor/target pada audit dapat menjadi null, tetapi metadata menyimpan detail target yang diperlukan.</li>
        </ul></details>
        <div class="usage-callout">Periksa email dan identitas pada halaman detail sebelum menghapus. Periksa juga apakah target adalah satu-satunya super-admin aktif.</div>
    </section>

    <section id="admin-guide-panel-8" class="usage-panel" role="tabpanel" aria-labelledby="admin-guide-step-8" data-usage-panel hidden>
        <h2>8. Membaca audit log</h2>
        <p>Audit dapat dibuka dari halaman detail akun atau <a href="{{ route('admin-management.audit') }}">Audit log</a> global. Daftar global menyajikan waktu, aksi, pelaku, akun terkait, alasan, dan metadata. Buka <strong>Lihat</strong> untuk membaca metadata; hasil ditampilkan 20 catatan per halaman.</p>
        <p>Gunakan pencarian untuk mencocokkan email pelaku/target atau nama/email yang tersimpan pada metadata. Filter jenis aksi mencari bagian teks event, misalnya `admin.deactivated`. Kolom filter tidak memiliki batas panjang server khusus.</p>
        <details open><summary>Jenis perubahan yang dicatat</summary><ul>
            <li>`admin.created`, `admin.updated`, `admin.roles_updated`, `admin.permissions_updated`.</li>
            <li>`admin.activated`, `admin.deactivated`, `admin.verified`.</li>
            <li>`admin.password_reset`, `admin.own_password_changed`, `admin.deleted`.</li>
        </ul></details>
        <p>Alasan wajib untuk perubahan status, verifikasi, reset password admin lain, dan penghapusan. Alasan pada create/edit opsional; penggantian password sendiri tidak meminta alasan. Password tidak pernah dicatat ke metadata audit.</p>
        <a class="button primary" href="{{ route('admin-management.audit') }}">Buka audit log</a>
    </section>

    <div class="usage-controls">
        <span class="usage-progress" data-usage-progress aria-live="polite">Langkah 1 dari 8</span>
        <div><button class="button" type="button" data-usage-previous disabled>Sebelumnya</button><button class="button primary" type="button" data-usage-next>Langkah berikutnya</button></div>
    </div>
</div>
