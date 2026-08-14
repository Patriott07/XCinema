# Phase 4: Seat Selection & Payment Checkout

## Overview
Implementasi halaman pemilihan kursi interaktif (2-kolom layout) dan halaman checkout pembayaran dengan integrasi Midtrans Snap.

## File Structure

### Controllers
- `app/Http/Controllers/SeatSelectionController.php` — GET halaman kursi, POST lock/unlock seat via Redis
- `app/Http/Controllers/CheckoutController.php` — GET halaman checkout, POST proses pembayaran (DB transaction + Midtrans)

### Views
- `resources/views/booking/seats.blade.php` — Halaman pemilihan kursi (2-kolom: kiri peta kursi, kanan ringkasan pesanan)
- `resources/views/booking/checkout.blade.php` — Halaman pembayaran + Midtrans Snap JS
- `resources/views/booking/success.blade.php` — Halaman sukses pembayaran
- `resources/views/booking/pending.blade.php` — Halaman menunggu pembayaran

### Components
- `resources/views/components/seat-legend.blade.php` — Legenda status kursi
- `resources/views/components/screen-indicator.blade.php` — Indikator area layar
- `resources/views/components/order-summary-card.blade.php` — Kartu ringkasan pesanan (sticky, kanan)

### Services
- `app/Services/MidtransService.php` — Wrapper Midtrans Snap dengan mock fallback
- `config/midtrans.php` — Konfigurasi Midtrans (server_key, client_key, diskon member 10%)

## Seat Layout (Studio 1)
```
Row A-B (1-2): Seat 1-15
Row C-K (3-11): Seat 3-15 (kolom 1-2 = gang tengah)
```
Total: 147 seats

## API Endpoints

### Seat Locking (session-based, rate limited: 5 req/menit)
> Endpoint ini didefinisikan di `routes/web.php` (bukan `routes/api.php`) di dalam grup
> `['auth', 'throttle:5,1']` dengan prefix `/api/...` dan nama route `api.showtimes.*`.
> Tujuannya agar request berjalan dengan session login (`StartSession`) + CSRF,
> sehingga user yang sudah login tidak mendapat error **Unauthenticated** (401) saat memilih kursi.
> Frontend mengirim header `X-CSRF-TOKEN` (dari `<meta name="csrf-token">`) dan cookie session.
```
POST /api/showtimes/{showtime}/lock-seats
Body: { "seat_ids": [1, 2, 3] }
Response: { "locked": [1,2], "ttl": 600 }

POST /api/showtimes/{showtime}/release-seats
Body: { "seat_ids": [1, 2, 3] }
```

### Booking Flow
```
GET  /showtimes/{showtime}/seats             → ShowtimeController@seats (PUBLIC, merender booking.seats)
GET  /booking/showtimes/{showtime}/seats     → SeatSelectionController@seats
GET  /booking/showtimes/{showtime}/checkout  → CheckoutController@show
POST /booking/showtimes/{showtime}/checkout  → CheckoutController@process
GET  /booking/success/{code}                 → CheckoutController@success
GET  /booking/pending/{code}                 → CheckoutController@pending
```

> Kedua halaman kursi (`/showtimes/{id}/seats` publik dan `/booking/showtimes/{id}/seats` auth)
> merender view yang sama: `resources/views/booking/seats.blade.php`.
> Seleksi kursi disimpan di `sessionStorage` (client-side). Tombol **"Lanjut ke Pembayaran"**
> mengarah ke `booking.checkout` dengan membawa `seat_ids[]` pada query string,
> sehingga `CheckoutController@show` tahu kursi mana yang dipilih tanpa refresh.

## Concurrency & Race Condition Safety
- Redis lock TTL = 600 detik (10 menit)
- Lock key: `lock:showtime:{id}:seat:{seat_id}`
- Value = user_id (owner)
- Hanya owner lock yang bisa release
- Seat dijual (paid) → status `sold` di DB, tidak bisa dikunci

## Midtrans Integration
1. Halaman checkout (form `booking.checkout`) di-submit **via AJAX** (`fetch`) ke `POST /booking/showtimes/{id}/checkout`
2. Validasi lock Redis masih valid & milik user
3. DB Transaction:
   - Create `booking` (status `pending`)
   - Create `booking_seats` records (`price_at_purchase`)
   - Release Redis locks
4. Call Midtrans Snap API → dapat `snap_token`
5. Response **JSON 201**: `{ success, data: { booking_code, snap_token, total_amount, midtrans_configured } }`
6. Frontend trigger `window.snap.pay(snapToken, callbacks)`
7. Callbacks:
   - `onSuccess` → redirect `/booking/success/{code}`
   - `onPending` → redirect `/booking/pending/{code}`
   - `onError` → alert error
   - `onClose` → alert timeout warning

## Mock Mode
Jika `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` tidak di-set di `.env`:
- MidtransService mengembalikan mock snap token (format `mock-...`)
- `midtrans_configured` = `false` pada respons JSON
- Frontend mendeteksi `mock-` / `configured=false` → alert lalu redirect ke success page
- Jika key valid, respons berisi `snap_token` UUID asli dari sandbox Midtrans dan modal Snap terbuka

## Konvensi Kolom (Jangan Terlewat)
Skema DB & model menggunakan nama kolom berikut (pernah salah di masa lalu):
- `bookings.booking_code` (BUKAN `code`)
- `bookings.total_amount` (BUKAN `total_price`)
- `booking_seats.price_at_purchase` (BUKAN `price`)
- Akses film/studio lewat relasi `Booking::showtime()->movie` / `showtime()->studio`

## Reaktivitas Kursi (Shared Alpine Store)
- `window.SeatStore = Alpine.reactive({...})` adalah satu-satunya "source of truth" untuk
  state kursi (pilihan, harga, jumlah, subtotal, lock ttl).
- Store dibuat **lazy** lewat `window.getSeatStore()` di dalam `init()` komponen.
  Jangan memanggil `Alpine.reactive()` di top-level inline `<script>` — Vite module
  (tempat `Alpine` hidup) dimuat *deferred*, sehingga `Alpine` masih `undefined`
  saat inline script parsing → akan melempar `Cannot read properties of undefined (reading 'isLoggedIn')`.
- Grid peta kursi (`booking/seats.blade.php`) dan kartu ringkasan
  (`components/order-summary-card.blade.php`) membaca store ini secara **reaktif**.
- Konsekuensi: tanpa sinkron manual — memilih / menghapus / membatalkan kursi otomatis
  memperbarui harga, jumlah, subtotal, tombol "Hapus pilihan", dan tombol "Lanjut".
- Klik kursi yang sudah dipilih = **uncheck** (melepas Redis lock).

## Skema Warna Kursi (sejalan visual guide)
| Status | Kutip |
|--------|-------|
| Tersedia | `bg-white` + border `#E3E5DC` |
| Dibooking | `bg-[#E9E9E1]` + border dashed `#CFCFC5` |
| Terisi | `bg-dark-green` (`#062F28`) |
| Pilihan | `bg-lime-accent` (`#9FE870`) + ring `#062F28` |

## Member Discount
- 10% off untuk user role `customer` (logged in)
- Dihitung di CheckoutController: `round(subtotal * 0.1)`

## Testing
```bash
php artisan test
# 21 tests passing (8 MovieShowtime + 12 Auth + 1 Example)
```

## Environment Variables (untuk Midtrans Sandbox/Production)
```env
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
```

> Cara mendapatkan key: login ke dashboard Midtrans → Settings → Access Keys
> (untuk sandbox: https://dashboard.sandbox.midtrans.com).

## Brand Styling
- Background: `#F4F5F0`
- Dark Green: `#062F28`
- Lime Accent: `#9FE870`
- Rounded: `rounded-3xl` (card), `rounded-full` (button)
- Font: Plus Jakarta Sans (UI) + Space Grotesk (Display)

## Alur Setelah Pembayaran (Konfirmasi, Tiket, Email)

1. **`POST /booking/confirm/{code}`** (auth) — dipanggil frontend setelah Snap `onSuccess`
   maupun mode demo. Mengubah status booking `pending → paid` (idempotent), hanya pemilik
   booking. Otomatis mengirim email tiket (PDF).
2. **`POST /midtrans/notification`** — webhook Midtrans (tanpa auth, signature diverifikasi
   oleh `Midtrans\Notification`). `settlement/capture` → paid, `expire` → expired,
   `cancel/deny/failure` → cancelled.
3. **`GET /booking/ticket/{code}`** (auth, hanya pemilik/admin) — unduh PDF tiket
   (dompdf, view `booking.ticket`, A5 landscape).
4. Email tiket: `app/Mail/BookingTicketMail.php` + view `emails.booking-ticket`,
   dilampiri PDF. Dikirim sinkron (`Mail::send`) — tidak bergantung queue worker.

### Status Kursi (source of truth: `App\Services\SeatMapService`)
- `sold`   = seat pada booking `paid`
- `locked` = seat pada booking `pending` (belum bayar) atau dikunci Redis
- `available` = selain itu

Kursi dengan booking aktif (`pending`/`paid`) tidak bisa dikunci ulang —
`lockSeats` dan `CheckoutController::process` menolaknya (`already_booked`).

### Pembersihan Pilihan Lama
Setelah pembayaran sukses, `sessionStorage.selectedSeats` dibersihkan di halaman
sukses & saat `confirmBooking`. Saat render ulang denah kursi, `restoreSelection`
hanya memulihkan kursi yang masih `available` (tidak sold/locked).
