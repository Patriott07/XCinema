# 10 — Testing

Proyek memakai PHPUnit (Laravel `php artisan test`) dengan **SQLite in-memory** dan
`RefreshDatabase`. Redis tetap dibutuhkan (test kursi memakai lock Redis).

## Menjalankan

```bash
php artisan test                 # semua (87 test, 275 assertions)
php artisan test --filter=AuthTest
php artisan test --filter=BookingTicketTest
```

## File Test & Cakupan

| File | Cakupan |
|------|---------|
| `tests/Feature/AuthTest.php` | Register (validasi, duplicate email), login sukses/gagal, logout, redirect per role |
| `tests/Feature/MovieShowtimeTest.php` | Beranda, cache katalog Redis, detail film + showtime, 404 slug salah, status kursi sold/locked, trailer/galeri |
| `tests/Feature/BookingTicketTest.php` | Konfirmasi pembayaran idempotent, webhook status, tiket PDF hanya pemilik/admin & setelah paid, email terkirim |
| `tests/Feature/SeatLockTest.php` | Lock kursi owner, release, kursi terkunci tidak bisa di-lock user lain |
| `tests/Feature/AdminDashboardTest.php` | Dashboard admin: akses, statistik, grafik |
| `tests/Feature/FnbDashboardTest.php` | Loket F&B: guest redirect, customer 403, staff/admin akses, orders JSON, filter + search, complete, pesanan tanpa snack → 404 |
| `tests/Feature/ProfileTest.php` | Edit profil: guest redirect, update data, email unik, ganti password (salah/benar current password) |
| `tests/Feature/WhatsAppTest.php` | Isi pesan tiket (kode booking/pickup), kirim WA saat terkonfigurasi, dilewati saat tidak |
| `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` | Smoke test bawaan |

## Konvensi & Tips

- **`RefreshDatabase`** → skema di-migrate ulang tiap test.
- **Assert teks ber-`&`**: `assertSee('...', false)` (jangan lewatkan argumen kedua).
- **`@js()` meng-escape `/`** menjadi `\/` — jangan assert URL mentah yang dirender lewat `@js`.
- **Midtrans di test**: tanpa key → mock mode; `Http::fake()` untuk WhatsApp/ekspos API.
- **Mail::fake()** dipakai agar email tidak benar-benar terkirim saat test.
- **Redis**: test kursi membuat lock nyata di Redis; pastikan Redis berjalan.

## Membuat Test Baru

Ikuti pola yang ada (buat data via `Model::create` langsung atau helper private di
`setUp()`). Contoh helper pembuatan booking lengkap bisa dilihat di
`tests/Feature/WhatsAppTest.php` / `FnbDashboardTest.php`.