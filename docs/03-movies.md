# 03 — Movies, Showtimes & Denah Kursi (Halaman Publik)

Dokumen ini menjelaskan halaman publik: beranda, detail film (trailer + galeri), jadwal
tayang, dan denah kursi. Cocok untuk dipahami pemula Laravel.

## Route Publik

| Method | Route | Nama | Controller | Fungsi |
|--------|-------|------|------------|--------|
| GET | `/` | `home` | `HomeController` | Beranda: hero + Now Showing + Upcoming + F&B |
| GET | `/movies/{slug}` | `movies.show` | `MovieController@show` | Detail film + jadwal 7 hari |
| GET | `/showtimes/{id}/seats` | `showtimes.seats` | `ShowtimeController@seats` | Denah kursi (read-only) |

> Route ini **publik**. Login hanya diperlukan untuk mengunci kursi & checkout.

## 1. Caching Katalog dengan Redis (`MovieCatalogService`)

`app/Services/MovieCatalogService.php`:

- `nowShowing()` → query film `now_showing` + `withCount('showtimes')`, di-cache di key
  Redis `movies:now_showing` selama 1 jam. Request berikutnya **tidak menyentuh MySQL**.
- `upcoming()` → key `movies:upcoming`.
- `flush()` → menghapus kedua key. Dipanggil setiap admin membuat/mengubah/menghapus film
  agar beranda langsung ter-update.

Detail: [06-services.md](06-services.md).

## 2. Beranda (`home.blade.php`)

1. **Hero** — panel `dark-green`, headline, CTA (berbeda untuk guest/login), strip poster.
2. **Now Showing** (`#now-showing`) — grid kartu film.
3. **Upcoming** (`#upcoming`) — hanya jika ada film upcoming.
4. **F&B** (`#snacks`) — daftar semua menu snack aktif (tanpa batas).

Statistik singkat (jumlah film, studio, kursi, booking) ikut ditampilkan.

## 3. Komponen Kartu Film (`components/movie-card.blade.php`)

`<x-movie-card :movie="$movie" />` menampilkan poster (fallback inisial), badge rating,
badge "Segera Tayang", judul, durasi, sinopsis (truncate), dan harga mulai jadwal.

## 4. Detail Film (`movies/show.blade.php`)

- Poster kiri, info kanan: status, rating, durasi, tanggal rilis, proyeksi, sinopsis.
- **Trailer**: tombol **"Lihat Trailer"** membuka modal layar gelap berisi video (YouTube
  embed **atau** file trailer yang di-upload), auto-play, bisa fullscreen; tutup via tombol ✕ / Esc.
- **Galeri**: strip horizontal `flex no-wrap` dengan scroll (`no-scrollbar`) + teks
  "geser untuk lihat lainnya". Klik gambar → **lightbox album** dengan tombol prev/next
  (`<` / `>`), counter gambar, dan navigasi keyboard (arrow keys).
  Semua interaksi ini diatur fungsi Alpine `movieMedia()`.
- **Jadwal tayang**: filter per-hari (7 hari ke depan, nama hari + tanggal, `buildWeek()`).
  Tiap slot menampilkan studio, jam, harga, dan tombol **Pilih Kursi** → `showtimes.seats`.

## 5. Denah Kursi (`showtimes/seats.blade.php`)

`ShowtimeController@seats` membangun peta kursi via `SeatMapService::forShowtime()`:

- **sold** → kursi pada booking berstatus `paid`.
- **locked** → kursi pada booking `pending` ATAU terkunci Redis (diproses user lain).
- **available** → sisanya.

Frontend (Alpine `seatPicker`): grid interaktif, warna status, total harga live,
guest yang klik kursi diarahkan ke login. Seleksi disimpan di `sessionStorage`.

## Admin — Kelola Konten Film

`app/Http/Controllers/Admin/MovieController.php` (resource, `except show`):

- Form create/edit **halaman penuh** (`admin/movies/form.blade.php`) — bukan modal.
- **Trailer**: isi URL YouTube `trailer_url` ATAU upload file video `trailer_file`
  (mp4/webm/ogg/mov, maks 20 MB → disk `public/movie-trailers`). `handleTrailer()`
  menghapus file lama, sinkronisasi: upload file ⇒ `trailer_url` di-null; tombol
  "Hapus trailer" menghapus file.
- **Poster**: upload file atau URL.
- **Galeri**: tambah/hapus gambar (`handleGallery()`), urutan `sort_order`.
- Setiap perubahan memanggil `MovieCatalogService::flush()`.

`Movie::trailerEmbedUrl()` mengubah URL YouTube (`watch?v=`, `youtu.be/`, `embed/`)
menjadi URL embed; `trailerVideoUrl()` → `Storage::url(file)`; `hasTrailer()` → cek keduanya.

## Menjalankan Test

```bash
php artisan test --filter=MovieShowtimeTest
```

Mencakup: beranda menampilkan film, cache Redis aktif, detail film + showtime, 404 slug
salah, status kursi sold/locked, dan render trailer/galeri.