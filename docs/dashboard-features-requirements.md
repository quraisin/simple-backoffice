# Dashboard Features — Requirements

Status: Final — implementasi selesai

Perilaku implementasi dijelaskan di [Dashboard Features — Technical Documentation](dashboard-features-technical.md).

## Tujuan

Menyediakan ringkasan analitik yang membantu admin melihat kondisi customer, order, pendapatan, dan cart dari satu halaman dashboard.

## Kartu ringkasan

Dashboard menampilkan tiga kartu count:

- Jumlah customer aktif (customer yang belum soft-delete).
- Jumlah order selesai (status `paid`).
- Jumlah cart yang berhasil di-checkout (status `inactive`, yaitu cart yang dinonaktifkan setelah checkout berhasil).

Kartu menampilkan jumlah keseluruhan, tanpa filter tanggal grafik.

## Daftar data terbaru

Dashboard menampilkan maksimal 10 data terbaru untuk setiap daftar:

- Order semua status.
- Customer aktif.
- Cart semua status.

Setiap daftar menampilkan data ringkas dan tautan ke modul terkait bila tersedia. Tabel Order Terbaru menggabungkan nomor invoice, nama customer, dan email pada satu kolom; tabel Customer Aktif Terbaru menggabungkan nama, email, dan nomor telepon pada satu kolom serta menyediakan tombol Semua customer.

## Grafik dan filter

Dashboard menampilkan grafik tren untuk:

- Customer baru berdasarkan waktu pembuatan.
- Subtotal order sebelum pajak berdasarkan waktu pembuatan order.
- Jumlah order berdasarkan waktu pembuatan.

Filter rentang tanggal yang tersedia: Today (default), 7 Days, 1 Month, 6 Months, Last Year, dan Custom Date. Customer, pendapatan, dan order masing-masing memiliki filter status. Data customer membedakan aktif, nonaktif (soft-deleted), dan semua. Filter status order/pendapatan mencakup `processing`, `paid`, `cancelled`, dan semua status.

Rentang tanggal diterapkan pada ketiga grafik secara bersamaan. Grafik hingga 45 hari menampilkan bucket harian; rentang yang lebih panjang menampilkan bucket bulanan.

Setiap titik pada garis grafik menampilkan label tanggal/periode dan nilai saat pointer diarahkan ke titik. Titik juga dapat difokuskan dengan keyboard untuk menampilkan informasi yang sama.

## Akses dan integrasi

- Dashboard hanya dapat dibuka oleh admin aktif yang login dan memiliki permission `dashboard.access`.
- Halaman mengikuti layout dark/night backoffice.
- Customer aktif ditentukan dari `deleted_at IS NULL`; data customer nonaktif tetap dapat dihitung pada grafik melalui soft delete.
- Checkout yang berhasil menandai cart menjadi `inactive`; order dibayar (`paid`) dianggap selesai.

## Riwayat perubahan

- 2026-11-30: Requirement dashboard analitik dicatat dan implementasi dinyatakan selesai.
- 2026-12-01: Tooltip nilai ditambahkan untuk setiap titik grafik, termasuk dukungan fokus keyboard.

---

© 2026 Quraisenterprise. All rights reserved.
