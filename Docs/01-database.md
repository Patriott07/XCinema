# 01 — Database Schema, Relasi & Model

Dokumen ini menjelaskan skema database E-Cinema, relasi antar tabel, dan model Eloquent yang mewakilinya. Ditujukan agar mudah dipahami pemula Laravel.

## Skema Tabel

Berikut 7 tabel inti beserta kolomnya.

### 1. `users`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | ID unik |
| name | string | Nama |
| email | string unique | Email login |
| password | string | Hash password |
| phone | string(20) | Nomor HP |
| role | enum customer/admin | Peran user |
| timestamps | - | created_at, updated_at |

### 2. `movies`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| title | string | Judul film |
| slug | string unique | URL-friendly |
| synopsis | text nullable | Sinopsis |
| poster_url | string nullable | URL poster |
| duration_minutes | smallint | Durasi (menit) |
| rating | string(10) | Rating umur (13+, SU, dst) |
| status | enum now_showing/upcoming | Status tayang |
| release_date | date | Tanggal rilis |

### 3. `studios`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| name | string unique | Nama studio |
| capacity | smallint | Kapasitas total |
| total_rows | smallint | Jumlah baris |
| total_columns | smallint | Jumlah kolom |

### 4. `seats`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| studio_id | FK → studios | Studio induk |
| row_number | smallint | Nomor baris (1, 2, …) |
| seat_number | smallint | Nomor kursi dalam baris |
| label | string | Label tampilan (A1, A2) |

Unique constraint: `(studio_id, row_number, seat_number)` dan `(studio_id, label)`.

### 5. `showtimes`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| movie_id | FK → movies | Film |
| studio_id | FK → studios | Studio |
| show_date | date | Tanggal tayang |
| start_time | time | Jam mulai |
| end_time | time | Jam selesai |
| price | bigint | Harga tiket (rupiah) |

### 6. `bookings`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| booking_code | string unique | Kode booking (TIX-…) |
| user_id | FK → users | Pembeli |
| showtime_id | FK → showtimes | Jadwal |
| customer_name/email/phone | - | Data pemesan |
| total_amount | bigint | Total bayar |
| discount_amount | bigint | Diskon (default 0) |
| status | enum pending/paid/expired/cancelled | Status order |
| snap_token | string nullable | Token Midtrans |
| paid_at | timestamp nullable | Waktu lunas |

### 7. `booking_seats`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| booking_id | FK → bookings | Booking induk |
| seat_id | FK → seats | Kursi |
| seat_label | string nullable | Salinan label kursi |
| price_at_purchase | bigint | Harga saat dibeli |
| status | string pending/sold/released | Status kursi |

## Relasi (Diagram ER)

```
users 1 ──── * bookings * ──── 1 showtimes * ──── 1 movies
                                │
                                │ * 1
                           studios 1 ──── * seats * ──── * booking_seats * ────1 bookings
```

Ringkasan relasi:
- **User** `hasMany` **Booking**
- **Movie** `hasMany` **Showtime**
- **Studio** `hasMany` **Seat** & **Showtime**
- **Showtime** `belongsTo` **Movie** & **Studio**; `hasMany` **Booking**
- **Booking** `belongsTo` **User** & **Showtime**; `hasMany` **BookingSeat**
- **Seat** `belongsTo` **Studio**; `hasMany` **BookingSeat**
- **BookingSeat** `belongsTo` **Booking** & **Seat**

## Model Eloquent

Semua model ada di `app/Models/`. Yang penting diperhatikan:

- `User::isAdmin()` → helper cek role admin.
- `Booking` memakai konstanta status (`STATUS_PAID` dst) agar tidak ada string ajaib.
- `Booking::isPaid()` → cek apakah tiket sudah lunas.
- Attribute yang butuh cast (misal `release_date`, `paid_at`) di-declare di method `casts()`.

Contoh pemakaian eager loading:

```php
$bookings = Booking::with(['showtime.movie', 'user', 'bookingSeats.seat'])->get();
```

## Menjalankan Migrasi & Seed

```bash
php artisan migrate:fresh --seed
```

`migrate:fresh` menghapus semua tabel lalu membuat ulang, `--seed` mengisi data awal. Seeder utama (`.cinemaSeeder`) membuat:
- Admin: `admin@ecinema.test` / `password`
- Customer: `user@ecinema.test` / `password`
- 4 film, 3 studio, 112 kursi, 7 jadwal tayang