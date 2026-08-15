# 07 — Metode Penting di Luar CRUD

Inventarisasi metode/metode khusus yang **bukan** CRUD standar (create/read/update/delete)
tapi krusial untuk perilaku aplikasi. Dipakai sebagai referensi cepat saat debugging atau
penambahan fitur. Detail alur: [04-booking.md](04-booking.md).

## Model

### `App\Models\Booking`
| Metode | Keterangan |
|--------|------------|
| `generateBookingCode()` | Kode unik `EC-` + 8 huruf kapital acak. |
| `generateFoodPickupCode()` | Kode unik `FM-` + 6 huruf kapital acak. |
| `expireStalePending(int $minutes = 15)` | Bulk-update booking `pending` berumur > 15 menit → `expired`. Dipanggil "lazy" di banyak entry point. |
| `activeForShowtime(int $showtimeId)` | Builder booking aktif (bukan `expired`/`cancelled`) untuk satu jadwal. |
| `isPaid()` / `isExpired()` | Cek status via konstanta. |
| `hasSnacks()` | Ada F&B? (`snack_total > 0` dan `food_pickup_code` terisi). |
| `isFoodWaiting()` / `isFoodCompleted()` | Status F&B. `NULL` food_status dianggap `waiting`. |
| `seatsSubtotal()` / `snackSubtotal()` | Hitung ulang subtotal dari relasi (harga saat pembelian). |
| Konstanta | `STATUS_PENDING/PAID/EXPIRED/CANCELLED`, `FOOD_WAITING/COMPLETED`, `PAYMENT_EXPIRY_MINUTES = 15`. |

### `App\Models\User`
| Metode | Keterangan |
|--------|------------|
| `isAdmin()` | role `admin`. |
| `isFnbStaff()` | role `staff` **atau** `admin`. |

### `App\Models\Movie`
| Metode | Keterangan |
|--------|------------|
| `upcomingShowtimes()` | Showtime dengan `show_date >= hari ini`. |
| `trailerEmbedUrl()` | Ubah URL YouTube (`watch?v=`, `youtu.be/`, `embed/`) → `youtube.com/embed/...`. |
| `trailerVideoUrl()` | `Storage::url()` dari `trailer_file` (file upload). |
| `hasTrailer()` | Punya sumber trailer (YouTube atau file)? |
| `galleries()` | Galeri diurutkan `sort_order`, lalu `id`. |

### `App\Models\Showtime`
| Metode | Keterangan |
|--------|------------|
| `seatsSold()` | `hasManyThrough` BookingSeat via Booking (untuk analitik okupansi). |

## Controller

### `SeatSelectionController`
| Metode | Keterangan |
|--------|------------|
| `lockSeats()` | Lock kursi via Redis `SET NX EX 600`. Menolak kursi `already_booked`/`locked_by_other`. Rate limit `5,1`. |
| `releaseSeats()` | Hapus lock — **hanya jika pemilik** adalah user saat ini. |

### `CheckoutController`
| Metode | Keterangan |
|--------|------------|
| `process()` | Validasi lock, hitung diskon member, **DB transaction** (booking + kursi + snack), lepas lock, panggil Snap. |
| `confirm($code)` | Konfirmasi lunas **idempotent** (`pending → paid`, `food_status = waiting`), lalu kirim email + WhatsApp. Hanya pemilik. |
| `notification()` | Webhook Midtrans: verifikasi signature; `settlement/capture` → paid, `expire` → expired, `cancel/deny/failure` → cancelled. |
| `payToken($code)` | Snap token baru untuk resume pembayaran (cek pemilik, status pending). |
| `pending($code)` | Redirect cerdas: lunas → success, expired → my-tickets. |
| `ticket($code)` | Download PDF; hanya pemilik/admin dan setelah `paid`. |
| `markAsPaid()` (private) | Update paid + panggil `sendTicketEmail()` & `sendTicketWhatsApp()`. |
| `sendTicketEmail()` / `sendTicketWhatsApp()` (private) | Kirim tiket; error di-log, tidak menggagalkan flow. |

### `FnbController`
| Metode | Keterangan |
|--------|------------|
| `orders()` | JSON list pesanan F&B (filter `waiting/completed/all` + search kode/nama) + stats. |
| `complete(Booking)` | Tandai `food_status = completed`; hanya pesanan ber-snack (404 jika tidak). |
| `ordersQuery()` / `orderPayload()` / `stats()` (private) | Query + payload JSON + counter antrean. |

### `Admin\DashboardController`
| Metode | Keterangan |
|--------|------------|
| `unsoldPrimeSeats()` | Hitung kursi prime (baris/kolom tengah) yang belum terisi pada jadwal mendatang. |
| `weekendProjection()` | Estimasi pendapatan akhir pekan = rata-rata 7 hari terakhir × 1.35. |
| `averageOccupancy()` | Rata-rata % kursi terisi dari jadwal yang belum tayang. |

### `Admin\BookingManagementController`
| Metode | Keterangan |
|--------|------------|
| `export()` | Stream CSV booking sesuai filter aktif (tanpa library, `fputcsv`). |
| `seatMap()` | JSON map kursi + harga untuk form booking manual. |
| `cancel(Booking)` | Batalkan booking `pending` saja. |
| `upcomingShowtimes()` / `validatedBooking()` / `takenSeatLabels()` (private) | Helper form manual: daftar jadwal, validasi kursi, deteksi konflik kursi. |

### `Admin\MovieController`
| Metode | Keterangan |
|--------|------------|
| `handleTrailer()` (private) | Upload file trailer (hapus file lama), atau hapus bila `remove_trailer`. Upload file ⇒ `trailer_url = null`. |
| `handlePoster()` / `handleGallery()` (private) | Upload/URL poster; tambah/hapus galeri. |
| `uniqueSlug()` (private) | Generate slug unik dari judul. |

### `AuthController` & `ProfileController`
| Metode | Keterangan |
|--------|------------|
| `redirectForRole()` (Auth) | admin → `/admin/dashboard`, staff → `/fnb`, customer → `/`. |
| `update()` (Profile) | Validasi email unik; ganti password wajib `current_password` benar. |

## Service
| Service | Metode khusus |
|---------|---------------|
| `MidtransService` | `createSnapToken`, `mockSnapToken`, `expireTransaction`, `isConfigured` |
| `WhatsAppService` | `sendMessage`, `sendTicket`, `ticketMessage`, `isConfigured` |
| `MovieCatalogService` | `nowShowing`, `upcoming`, `flush` (+ konstanta key cache) |
| `SeatMapService` | `forShowtime`, `occupiedSeatIds` |

Detail: [06-services.md](06-services.md).

## Middleware & Alias

- `EnsureUserIsAdmin` (alias `admin`) → hanya admin.
- `EnsureUserIsFnbStaff` (alias `staff`) → staff/admin.
- Alias didaftarkan di `bootstrap/app.php`.

## Logika yang Wajib Diketahui (gotcha)

1. **Idempotent confirm** — `markAsPaid` aman dipanggil berulang.
2. **Null `food_status`** dianggap `waiting` (backward compatibility).
3. **Mock Midtrans** — tanpa key, tidak ada transaksi nyata; frontend redirect langsung sukses.
4. **Lock Redis mati** → pemilihan kursi gagal; Redis adalah dependency wajib.
5. **WA/Email gagal** → hanya di-log, pembayaran tetap sukses.
6. `@js()` meng-escape `/` menjadi `\/` — jangan assert URL mentah dari data `@js` di test.