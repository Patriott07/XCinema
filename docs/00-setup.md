# 00 — Setup & Foundation

Dokumen ini menjelaskan persyaratan sistem, konfigurasi awal, dan cara menjalankan proyek
**E-Cinema**. Cocok untuk pemula Laravel maupun developer yang baru bergabung.

## Teknologi yang Dipakai

| Komponen | Teknologi | Catatan |
|----------|-----------|---------|
| Framework | Laravel 12 (PHP ^8.2) | Monolith fullstack |
| Frontend | Blade + Tailwind CSS v4 + Alpine.js v3 | Server-rendered + interaktif |
| Build tool | Vite 7 | Aset CSS/JS, `laravel-vite-plugin` |
| Database | MySQL 8.0 | Relasional |
| Cache & Lock | Redis 7.x (phpredis) | Kursi, katalog film, queue |
| Queue | Laravel Queue (Redis) | Terkoneksi, siap pakai untuk email/PDF async |
| Payment | Midtrans Snap | Gateway pembayaran (sandbox/produksi) |
| PDF | barryvdh/laravel-dompdf | Generate tiket PDF (A5 landscape) |
| WhatsApp | Fonnte (REST) | Kirim tiket + kode ambil ke nomor pelanggan |
| Email | SMTP (Brevo/Resend/etc.) | Kirim tiket PDF; default `log` untuk dev |
| UI extras | AOS, Chart.js, lucide | Animasi scroll, grafik dashboard, ikon |

## 1. Requirement

- **PHP** >= 8.2 (XAMPP: PHP 8.2+) dengan ekstensi: `pdo_mysql`, `mbstring`, `dom`, `gd` (opsional).
- **Composer** (2.x).
- **Node.js** 18+ & npm (untuk Vite).
- **MySQL** 8.x (XAMPP `mysql`).
- **Redis** 7.x. Di Windows bisa pakai build Redis resmi, Memurai, atau Redis via WSL/XAMPP.
  Pastikan ekstensi PHP `redis` aktif (cek `php -m`). Jalankan service Redis sebelum menjalankan app.

## 2. Konfigurasi `.env`

```env
APP_NAME=E-Cinema
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=e_cinema
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

> **Catatan**: Aplikasi **membutuhkan Redis** (lock kursi & cache katalog). Jika Redis mati,
> pemilihan kursi akan gagal.

## 3. Menyiapkan Database

```bash
"/c/xampp/mysql/bin/mysql" -u root -e "CREATE DATABASE IF NOT EXISTS e_cinema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## 4. Instalasi

```bash
# Backend
composer install
cp .env.example .env          # lalu sesuaikan kredensial
php artisan key:generate
php artisan migrate --seed

# Frontend
npm install
npm run build                 # produksi (Vite); pakai `npm run dev` saat pengembangan

# Jalankan
php artisan serve
```

Buka http://localhost:8000.

### Akun Demo (hasil seeder)

| Peran | Email | Password |
|-------|-------|----------|
| Admin | `admin@ecinema.test` | `password` |
| Customer | `user@ecinema.test` | `password` |

> Role **staff** (loket F&B) tidak di-seed. Buat lewat Admin → Users → "Tambah User" dengan
> role *Staff F&B*, atau ubah role user yang ada.

## 5. Integrasi Opsional (agar berfungsi penuh)

App tetap jalan tanpa ini — hanya fitur terkait yang jadi non-aktif/mock.

- **Midtrans**: isi `MIDTRANS_SERVER_KEY` & `MIDTRANS_CLIENT_KEY` (sandbox) → Snap asli;
  tanpa key → mock mode (redirect langsung ke halaman sukses). Lihat [04-booking.md](04-booking.md).
- **WhatsApp (Fonnte)**: isi `WHATSAPP_FONNTE_TOKEN` → tiket terkirim via WA; tanpa token → dilewati.
  Lihat [09-notifications.md](09-notifications.md).
- **Email**: ganti `MAIL_MAILER=log` → `smtp` + kredensial provider (Brevo/Resend/Mailtrap).
  Lihat [09-notifications.md](09-notifications.md).

## 6. Identitas Visual (Design Tokens)

Token dipakai di `resources/css/app.css` via `@theme` Tailwind v4.

| Token | Nilai | Pemakaian |
|-------|-------|-----------|
| `lime-accent` | `#9FE870` | Tombol utama, highlight |
| `dark-green` | `#062F28` | Header, teks penting, aksen gelap |
| `ink` | `#F4F5F0` | Background lembut |
| `border-soft` | `#E3E5DC` | Border card |
| `gray-soft` | `#787878` | Teks netral/caption |

- **Tipografi**: *Plus Jakarta Sans* (UI) + *Space Grotesk* (heading/harga, `font-display`).
- **Radius**: card `rounded-3xl`, tombol `rounded-full`.

## 7. Struktur Layout

`resources/views/layouts/app.blade.php` menyediakan header sticky (navigasi auth-aware),
flash message, dan stack `@stack('head')`/`@stack('scripts')`. Halaman memakai
`@extends('layouts.app')` → `@section('content')`.

## 8. Menjalankan Test

```bash
php artisan test   # 87 test, 275 assertions
```

Detail: [10-testing.md](10-testing.md).