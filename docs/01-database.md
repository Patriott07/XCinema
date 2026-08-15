# 01 — Database Schema, Relasi & Model

Dokumen ini menjelaskan skema database E-Cinema terkini, relasi antar tabel, dan model
Eloquent. Ditujukan agar mudah dipahami pemula Laravel.

## Skema Tabel

### 1. `users`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | ID unik |
| name | string | Nama |
| email | string unique | Email login |
| password | string | Hash password (cast `hashed`) |
| phone | string(20) nullable | Nomor HP (dipakai untuk kirim WA) |
| role | enum `customer`/`staff`/`admin` | Peran user |
| timestamps | - | created_at, updated_at |

### 2. `movies`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| title | string | Judul film |
| slug | string unique | URL-friendly |
| synopsis | text nullable | Sinopsis |
| poster_url | string nullable | URL poster |
| trailer_url | string nullable | URL YouTube trailer |
| trailer_file | string nullable | Path file video trailer (disk `public`) |
| projection_type | string nullable | Format: 2D / 3D / IMAX |
| base_price | bigint nullable | Harga dasar |
| duration_minutes | smallint | Durasi (menit) |
| rating | string(10) | Rating umur (13+, SU, dst) |
| status | enum `now_showing`/`upcoming` | Status tayang |
| release_date | date | Tanggal rilis (cast `date`) |

### 3. `movie_galleries`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| movie_id | FK → movies | Film pemilik |
| image_url | string | URL gambar |
| sort_order | integer | Urutan tampil |
| timestamps | - | - |

### 4. `studios`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| name | string unique | Nama studio |
| capacity | smallint | Kapasitas total |
| total_rows | smallint | Jumlah baris |
| total_columns | smallint | Jumlah kolom |

### 5. `seats`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| studio_id | FK → studios | Studio induk |
| row_number | smallint | Nomor baris |
| seat_number | smallint | Nomor kursi dalam baris |
| label | string | Label tampilan (A1, A2, …) |

Unique: `(studio_id, row_number, seat_number)` dan `(studio_id, label)`.

### 6. `showtimes`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| movie_id | FK → movies | Film |
| studio_id | FK → studios | Studio |
| show_date | date | Tanggal tayang (cast `date`) |
| start_time | time | Jam mulai |
| end_time | time | Jam selesai |
| price | bigint | Harga tiket |

### 7. `bookings`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| booking_code | string unique | Kode booking format `EC-XXXXXXXX` |
| user_id | FK → users | Pemilik akun |
| showtime_id | FK → showtimes | Jadwal |
| customer_name / email / phone | - | Data pemesan (untuk tiket & WA) |
| total_amount | bigint | Total bayar |
| discount_amount | bigint | Diskon (default 0) |
| snack_total | bigint | Subtotal F&B (default 0) |
| food_pickup_code | string nullable | Kode ambil F&B format `FM-XXXXXX` |
| food_status | enum `waiting`/`completed` nullable | Status pesanan F&B (null = waiting) |
| status | enum `pending`/`paid`/`expired`/`cancelled` | Status order |
| snap_token | string nullable | Token Midtrans |
| paid_at | timestamp nullable | Waktu lunas |

### 8. `booking_seats`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| booking_id | FK → bookings | Booking induk |
| seat_id | FK → seats | Kursi |
| seat_label | string nullable | Salinan label kursi |
| price_at_purchase | bigint | Harga saat dibeli |
| status | string(20) default `pending` | `pending`/`sold`/`released` |

Unique: `(booking_id, seat_id)`.

### 9. `snacks`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| name | string unique | Nama menu |
| description | text nullable | Deskripsi |
| price | bigint | Harga |
| emoji | string nullable | Emoji menu |
| image_url | string nullable | Foto produk |
| is_active | boolean | Tampil di checkout? |

### 10. `booking_snacks`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint PK | - |
| booking_id | FK → bookings | Booking induk |
| snack_id | FK → snacks | Menu |
| snack_name | string | Salinan nama menu |
| price_at_purchase | bigint | Harga saat dibeli |
| quantity | integer | Jumlah |

## Relasi (Diagram ER)

```
users 1 ──── * bookings * ──── 1 showtimes * ──── 1 movies 1 ──── * movie_galleries
                                 │                movies 1 ──── * showtimes
                                 │ * 1            movies 1 ──── * snacks (opsional via)
                           studios 1 ──── * seats * ──── * booking_seats * ────1 bookings
bookings 1 ──── * booking_snacks * ──── 1 snacks
```

Ringkasan relasi (model di `app/Models/`):

- **User** `hasMany` **Booking**
- **Movie** `hasMany` **Showtime**, `hasMany` **MovieGallery**
- **Studio** `hasMany` **Seat** & **Showtime**
- **Showtime** `belongsTo` **Movie** & **Studio**; `hasMany` **Booking**
- **Booking** `belongsTo` **User** & **Showtime**; `hasMany` **BookingSeat** & **BookingSnack**;
  `hasManyThrough` **Snack** (`snacks()`)
- **Seat** `belongsTo` **Studio**; `hasMany` **BookingSeat**
- **BookingSeat** `belongsTo` **Booking** & **Seat**
- **BookingSnack** `belongsTo` **Booking** & **Snack**
- **Showtime** `hasManyThrough` **BookingSeat** via Booking (`seatsSold()`)

## Konvensi Kolom Penting (Jangan Terlewat)

- `bookings.booking_code` (BUKAN `code`), format `EC-...`.
- `bookings.total_amount` (BUKAN `total_price`).
- `booking_seats.price_at_purchase` (BUKAN `price`).
- `booking_snacks.price_at_purchase` (BUKAN `price`).
- Akses film/studio via relasi: `Booking::showtime()->movie` / `showtime()->studio`.
- Status tidak memakai string ajaib — selalu lewat konstanta `Booking::STATUS_*` dan `Booking::FOOD_*`.

## Model Helper (ringkasan)

- `User::isAdmin()` / `User::isFnbStaff()` → cek role.
- `Booking::generateBookingCode()` / `generateFoodPickupCode()` → kode unik.
- `Booking::expireStalePending()` → auto-expire booking pending > 15 menit (lazy).
- `Booking::activeForShowtime($showtimeId)` → booking aktif untuk sebuah jadwal.
- `Booking::isPaid()` / `isExpired()` / `hasSnacks()` / `isFoodWaiting()` / `isFoodCompleted()`.
- `Movie::trailerEmbedUrl()` / `trailerVideoUrl()` / `hasTrailer()`.
- `Showtime::seatsSold()`.

Detail lengkap: [07-non-crud-methods.md](07-non-crud-methods.md).

## Menjalankan Migrasi & Seed

```bash
php artisan migrate:fresh --seed
```

Seeder `CinemaSeeder` membuat: admin `admin@ecinema.test`/`password`, customer
`user@ecinema.test`/`password`, 4 film, 3 studio (Studio 1 dengan layout kursi custom —
gang tengah), 112+ kursi, 8 menu snack, dan jadwal tayang.