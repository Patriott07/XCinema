# 00 — Setup & Foundation

Dokumen ini menjelaskan langkah penyiapan awal proyek E-Cinema. Cocok untuk pemula Laravel.

## Teknologi yang Dipakai

| Komponen | Teknologi | Catatan |
|----------|-----------|---------|
| Framework | Laravel 12 | Monolith fullstack |
| Frontend | Blade + Tailwind CSS v4 + Alpine.js | Server-rendered + interaktif |
| Database | MySQL 8.0 | Relasional |
| Cache & Lock | Redis 7.x | Kursi, movie, queue |
| Queue | Laravel Queue (Redis) | PDF tiket & email async |
| Payment | Midtrans Snap | Gateway pembayaran |
| PDF | barryvdh/laravel-dompdf | Generate tiket PDF |
| QR Code | Digenerate saat runtime | Tanpa ekstensi GD |

## 1. Konfigurasi `.env`

Ubah driver ke MySQL & Redis:

```env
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

> **Catatan**: Pastikan ekstensi PHP `redis` aktif, dan lakukan eksekusi ulang `composer dump-autoload` jika driver memakai `predis`.

## 2. Membuat Database MySQL

Gunakan CLI MySQL (sesuaikan path XAMPP):

```bash
"/c/xampp/mysql/bin/mysql" -u root -e "CREATE DATABASE IF NOT EXISTS e_cinema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## 3. Instalasi Package

```bash
# Backend
composer require barryvdh/laravel-dompdf midtrans/midtrans-php

# Frontend
npm install alpinejs
npm install
```

## 4. Desain Sistem (Palet Warna)

Berdasarkan panduan visual proyek:

| Token | Nilai | Pemakaian |
|-------|-------|-----------|
| `lime-accent` | `#9FE870` | Tombol utama, highlight |
| `dark-green` | `#062F28` | Header, teks penting |
| `ink` | `#F4F5F0` | Background lembut |
| `border-soft` | `#E3E5DC` | Border card |
| `gray-soft` | `#787878` | Teks netral/caption |

Dipakai sebagai token Tailwind v4 di `resources/css/app.css` melalui `@theme`.

### Tipografi
- **Plus Jakarta Sans** → body, form, tabel
- **Space Grotesk** → heading, angka harga (via `font-display`)

## 5. Struktur Layout

`resources/views/layouts/app.blade.php` berisi:
- Header sticky dengan navigasi auth-aware
- Container konten `@yield('content')`
- Flash message `session('status')`
- Stack `@stack('head')` & `@stack('scripts')`

Halaman memakai `@extends('layouts.app')` lalu `@section('content')`.

## 6. Menjalankan Vite (Aset Frontend)

```bash
npm run build   # produksi
npm run dev     # development (watcher)
```