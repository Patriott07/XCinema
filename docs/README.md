# Dokumentasi E-Cinema

Berikut dokumentasi lengkap aplikasi **E-Cinema (XCinema)** — sistem pemesanan tiket bioskop
dengan pembayaran Midtrans, penguncian kursi real-time via Redis, F&B pickup, dan pengiriman
tiket lewat email & WhatsApp.

> Semua file di folder ini adalah **docs** resmi proyek. Setiap perubahan kode yang mengubah
> perilaku harus diikuti pembaruan dokumen terkait.

## Daftar Isi

| # | Dokumen | Isi |
|---|---------|-----|
| 00 | [Setup & Foundation](00-setup.md) | Requirements, konfigurasi `.env`, instalasi, identitas visual |
| 01 | [Database, Relasi & Model](01-database.md) | Skema tabel, ER diagram, model Eloquent & helper |
| 02 | [Autentikasi & Role](02-auth.md) | Register/login/logout, alur redirect per role, keamanan |
| 03 | [Movies & Denah Kursi (Publik)](03-movies.md) | Katalog film, cache Redis, trailer, galeri, peta kursi |
| 04 | [Alur Booking & Pembayaran](04-booking.md) | Lock kursi → checkout → Midtrans → tiket → F&B |
| 05 | [Fitur Lengkap (Feature Matrix)](05-features.md) | Daftar fitur per peran: publik, customer, staff, admin |
| 06 | [Service Layer](06-services.md) | Midtrans, WhatsApp, MovieCatalog, SeatMap |
| 07 | [Metode Penting di Luar CRUD](07-non-crud-methods.md) | Inventarisasi metode non-CRUD & perilaku khusus |
| 08 | [Admin & Loket F&B](08-admin-fnb.md) | Dashboard analytics, booking manual, ekspor CSV, loket F&B |
| 09 | [Notifikasi & Pengiriman Tiket](09-notifications.md) | Email tiket (PDF), WhatsApp (Fonnte), notifikasi loket |
| 10 | [Testing](10-testing.md) | Suite test, cara menjalankan, cakupan per file |

## Ringkasan Singkat

- **Stack**: Laravel 12 (monolith) + Blade + Tailwind CSS v4 + Alpine.js, MySQL, Redis.
- **Pembayaran**: Midtrans Snap (dengan mock mode untuk development tanpa key).
- **Konkurensi**: kursi dikunci via Redis (`SET NX EX 600`), booking pending auto-expire 15 menit.
- **Peran**: `customer`, `staff` (loket F&B), `admin`.
- **Pengiriman**: email tiket PDF + WhatsApp (Fonnte) otomatis saat pembayaran lunas.