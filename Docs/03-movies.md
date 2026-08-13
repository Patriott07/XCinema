# 03 — Movies, Showtimes & Denah Kursi (Halaman Publik)

Dokumen ini menjelaskan halaman publik untuk menampilkan film, jadwal tayang, dan denah kursi. Cocok untuk dipahami pemula Laravel.

## Route Publik

| Method | Route | Nama | Controller | Fungsi |
|--------|-------|------|------------|--------|
| GET | `/` | `home` | `HomeController` | Beranda: hero + Now Showing + Upcoming |
| GET | `/movies/{slug}` | `movies.show` | `MovieController@show` | Detail film + jadwal tayang |
| GET | `/showtimes/{id}/seats` | `showtimes.seats` | `ShowtimeController@seats` | Denah kursi studio |

Semua route ini **publik** (bisa diakses tanpa login). Login hanya diperlukan untuk mengunci kursi & checkout (fase berikutnya).

## 1. Caching Katalog Film dengan Redis

`app/Services/MovieCatalogService.php` mengelola cache katalog film:

- **`now_showing()`** → query MySQL film `now_showing` + `withCount('showtimes')`, hasil disimpan di Redis key `movies:now_showing` selama 1 jam. Request berikutnya dibaca langsung dari RAM (tanpa sentuh MySQL).
- **`upcoming()`** → key `movies:upcoming`.
- **`flush()`** → menghapus kedua key. Dipanggil saat admin mengubah data film agar web langsung ter-update.

Penggunaan `Cache::remember($key, $ttl, $closure)`: jika key ada, kembalikan dari cache; jika tidak, jalankan query, simpan, lalu kembalikan.

## 2. Beranda (`home.blade.php`)

Struktur halaman:
1. **Hero** — panel `bg-dark-green`, headline, tombol CTA (berbeda untuk login/guest), dan strip poster featured.
2. **Now Showing** — grid kartu film via komponen `<x-movie-card>`.
3. **Upcoming** — hanya dirender jika ada film `upcoming`.

## 3. Komponen Kartu Film (`components/movie-card.blade.php`)

`<x-movie-card :movie="$movie" />` menampilkan:
- Poster (fallback huruf inisial jika `poster_url` kosong)
- Badge rating (`13+`, `SU`, …)
- Badge "Segera Tayang" untuk film upcoming
- Judul, durasi, dan sinopsis (truncate 2 baris)

## 4. Detail Film (`movies/show.blade.php`)

- Layout 2 kolom: poster di kiri, info di kanan.
- Badge status/rating/durasi/tanggal rilis.
- Sinopsis.
- Daftar **jadwal tayang** (showtime) dengan studio, jam, harga, dan tombol **Pilih Kursi**.

`MovieController@show` memuat film + showtime (eager load `studio`) yang tanggalnya >= hari ini, diurutkan tanggal lalu jam. Slug tidak ditemukan → `ModelNotFoundException` → 404.

## 5. Denah Kursi (`showtimes/seats.blade.php`)

`ShowtimeController@seats` membangun peta kursi per baris:

- **sold** → kursi dalam booking berstatus `paid`.
- **locked** → ada key Redis `lock:showtime:{id}:seat:{seat_id}` (diproses user lain / akan aktif penuh di Fase 4).
- **available** → sisanya.

Frontend memakai **Alpine.js** (`seatPicker`) untuk:
- Render grid kursi interaktif (baris A/B/C di kiri-kanan, kolom kursi di tengah).
- Warna: hijau lime = tersedia, kuning = diproses, merah = terjual, hijau gelap = pilihan user.
- Total harga live saat kursi dipilih (`price * jumlah`).
- Guest yang mengklik kursi diarahkan ke halaman login.

> **Catatan Fase 3**: penguncian kursi (Redis lock) masih ditampilkan statusnya saja. Proses penguncian saat klik + checkout akan dibangun di **Fase 4 & 5**.

## Menjalankan Test

```bash
php artisan test --filter=MovieShowtimeTest
```

Test mencakup: homepage menampilkan film, cache Redis aktif, detail film + showtime, 404 untuk slug salah, status kursi sold (dari booking paid) & locked (dari Redis).
