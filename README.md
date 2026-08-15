<div align="center">

# E-Cinema

**Sistem pemesanan tiket bioskop modern — pilih kursi real-time, bayar online, tiket langsung masuk email & WhatsApp.**

[![Laravel 12](https://img.shields.io/badge/Laravel-12-red?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-%5E8.2-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind%20CSS-v4-38BDF8?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.16-77C1D2?style=flat-square&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://mysql.com)
[![Redis](https://img.shields.io/badge/Redis-7-DC382D?style=flat-square&logo=redis&logoColor=white)](https://redis.io)
[![Midtrans](https://img.shields.io/badge/Payment-Midtrans%20Snap-0077B6?style=flat-square)](https://midtrans.com)
[![Tests](https://img.shields.io/badge/tests-87%20passed-9FE870?style=flat-square)](docs/10-testing.md)

</div>

---

## Tentang Proyek

E-Cinema adalah aplikasi **pemesanan tiket bioskop** lengkap yang dibangun dengan
Laravel 12. Mulai dari browsing film, memilih kursi secara *real-time* (dengan penguncian
kursi antiganda-booking), membayar lewat **Midtrans Snap**, sampai tiket PDF yang otomatis
terkirim ke **email** dan **WhatsApp** — plus manajemen F&B pickup yang dikelola petugas loket.

Proyek ini dirancang untuk 3 peran pengguna: **customer**, **staff** (loket F&B), dan **admin** —
setiap peran punya antarmuka dan ruang kerjanya sendiri.

## Fitur Unggulan

**Untuk penonton (customer)**
- Pilih kursi interaktif dengan penguncian real-time via Redis (TTL 10 menit, anti-dobel-booking).
- Checkout dengan F&B (popcorn, soda, dll.) dan diskon member 10%.
- Bayar dengan Midtrans Snap — ada *mock mode* untuk pengembangan tanpa API key.
- Tiket PDF A5 otomatis dikirim ke **email** dan info tiket + **kode ambil makanan** via **WhatsApp**.
- Booking pending bisa di-resume; otomatis kedaluwarsa setelah 15 menit.
- Detail film dengan **modal trailer** dan **album galeri**; riwayat "Tiket Saya"; edit profil.

**Untuk petugas loket (staff)**
- Dashboard Loket F&B dengan **notifikasi live** (polling + toast), filter status, dan pencarian instan kode pickup.
- Tandai pesanan selesai sekali klik.

**Untuk pengelola (admin)**
- Dashboard analitik: revenue, okupansi kursi, cashflow & penjualan per format (Chart.js).
- CRUD film (upload trailer video / link YouTube, poster, galeri), jadwal, snack, user, dan booking manual dengan peta kursi.
- Ekspor data booking ke CSV sesuai filter.

**Teknis**
- Katalog film di-cache di Redis (MySQL tidak tersentuh di request berikutnya).
- Arsitektur service layer yang rapi (`Midtrans`, `WhatsApp`, `SeatMap`, `MovieCatalog`).
- 87 test otomatis, desain responsif, animasi AOS, dan ikon lucide.

## Teknologi

| Lapisan | Teknologi |
|---------|-----------|
| Backend | PHP 8.2+, Laravel 12, MySQL 8, Redis 7 |
| Frontend | Blade, Tailwind CSS v4, Alpine.js 3, Vite 7 |
| Pembayaran | Midtrans Snap (sandbox/produksi) |
| Pengiriman | SMTP (Brevo/Resend), WhatsApp via Fonnte |
| PDF | barryvdh/laravel-dompdf |
| Lainnya | Chart.js, AOS, lucide |

## Mulai Cepat

Requirement: PHP 8.2+, Composer, Node 18+, MySQL 8, dan **Redis**.

```bash
# 1. Clone & install
git clone https://github.com/Patriott07/XCinema.git
cd XCinema
composer install
npm install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate
#   buat database `e_cinema` di MySQL, lalu sesuaikan DB_* dan REDIS_* di .env

# 3. Migrate + seed + build aset
php artisan migrate --seed
npm run build

# 4. Jalankan
php artisan serve
```

Buka **http://localhost:8000**.

### Akun demo

| Peran | Email | Password |
|-------|-------|----------|
| Admin | `admin@ecinema.test` | `password` |
| Customer | `user@ecinema.test` | `password` |

> Role **staff** dibuat lewat Admin → Users → role *Staff F&B*.

### Aktifkan fitur penuh (opsional)

| Fitur | Kunci `.env` | Tanpa kunci |
|-------|--------------|-------------|
| Pembayaran asli | `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` | Mock mode (langsung sukses) |
| Tiket WhatsApp | `WHATSAPP_FONNTE_TOKEN` | Dilewati otomatis |
| Email terkirim | `MAIL_MAILER=smtp` + kredensial SMTP | Hanya ditulis ke log |

Panduan lengkap: [docs/00-setup.md](docs/00-setup.md) dan [docs/09-notifications.md](docs/09-notifications.md).

## Menjalankan Test

```bash
php artisan test
# 87 tests, 275 assertions (SQLite in-memory)
```

## Dokumentasi

Seluruh arsitektur, alur bisnis, dan metode penting terdokumentasi di folder [`docs/`](docs/README.md):

- [Alur booking & pembayaran](docs/04-booking.md) — dari lock kursi sampai tiket terkirim.
- [Feature matrix](docs/05-features.md) — daftar fitur per peran.
- [Service layer](docs/06-services.md) & [metode non-CRUD](docs/07-non-crud-methods.md).
- [Admin & Loket F&B](docs/08-admin-fnb.md), [Notifikasi](docs/09-notifications.md), [Database](docs/01-database.md).

## Struktur Proyek

```
app/
  Http/Controllers/      # Auth, Home, Movie, Checkout, SeatSelection, Fnb, Profile, Admin/*
  Models/                # Movie, Showtime, Studio, Seat, Booking, Snack, dll.
  Services/              # MidtransService, WhatsAppService, MovieCatalogService, SeatMapService
  Mail/                  # BookingTicketMail (tiket PDF)
docs/                    # Dokumentasi resmi
resources/views/         # Blade (home, booking, admin, fnb, profile, emails, ...)
tests/Feature/           # 87 test
routes/web.php           # Semua route web (auth/admin/staff/booking/fnb)
```

## Lisensi

Proyek ini adalah aplikasi contoh; silakan dikembangkan dan dimodifikasi untuk kebutuhan masing-masing.