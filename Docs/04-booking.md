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

### Seat Locking (rate limited: 5 req/menit)
```
POST /api/showtimes/{showtime}/lock-seats
Body: { "seat_ids": [1, 2, 3] }
Response: { "locked": [1,2], "ttl": 600 }

POST /api/showtimes/{showtime}/release-seats
Body: { "seat_ids": [1, 2, 3] }
```

### Booking Flow
```
GET  /booking/showtimes/{showtime}/seats     → SeatSelectionController@seats
GET  /booking/showtimes/{showtime}/checkout  → CheckoutController@show
POST /booking/showtimes/{showtime}/checkout  → CheckoutController@process
GET  /booking/success/{code}                 → CheckoutController@success
GET  /booking/pending/{code}                 → CheckoutController@pending
```

## Concurrency & Race Condition Safety
- Redis lock TTL = 600 detik (10 menit)
- Lock key: `lock:showtime:{id}:seat:{seat_id}`
- Value = user_id (owner)
- Hanya owner lock yang bisa release
- Seat dijual (paid) → status `sold` di DB, tidak bisa dikunci

## Midtrans Integration
1. User submit form checkout
2. Validasi lock Redis masih valid & milik user
3. DB Transaction:
   - Create `booking` (status `pending`)
   - Create `booking_seats` records
   - Release Redis locks
4. Call Midtrans Snap API → dapat `snap_token`
5. Frontend trigger `window.snap.pay(snapToken, callbacks)`
6. Callbacks:
   - `onSuccess` → redirect `/booking/success/{code}`
   - `onPending` → redirect `/booking/pending/{code}`
   - `onError` → alert error
   - `onClose` → alert timeout warning

## Member Discount
- 10% off untuk user role `customer` (logged in)
- Dihitung di CheckoutController: `round(subtotal * 0.1)`

## Mock Mode
Jika `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` tidak di-set di `.env`:
- MidtransService mengembalikan mock snap token
- Checkout blade menampilkan banner "Mode demo"
- Klik "Bayar Sekarang" → simulasi 1.5 detik → redirect ke success page

## Testing
```bash
php artisan test
# 21 tests passing (8 MovieShowtime + 12 Auth + 1 Example)
```

## Environment Variables (untuk Midtrans Production)
```env
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
```

## Brand Styling
- Background: `#F4F5F0`
- Dark Green: `#062F28`
- Lime Accent: `#9FE870`
- Rounded: `rounded-3xl` (card), `rounded-full` (button)
- Font: Plus Jakarta Sans (UI) + Space Grotesk (Display)
