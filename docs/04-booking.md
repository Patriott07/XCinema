# 04 — Alur Booking, Pembayaran & Tiket

Dokumen ini menjelaskan alur lengkap pemesanan tiket: pilih kursi → checkout → bayar
(Midtrans) → konfirmasi → tiket (PDF + email + WhatsApp) → F&B pickup.

## Ringkasan Alur

```
Pilih film → pilih jadwal → pilih kursi (lock Redis)
   → checkout (is data + pilih F&B) → POST checkout (create booking pending)
   → Midtrans Snap (bayar) → konfirmasi (mark paid)
   → tiket PDF + email + WhatsApp + kode ambil F&B
```

## Endpoint

### Lock Kursi (auth, rate limit `5,1`)
> Endpoint didefinisikan di `routes/web.php` (bukan `api.php`) agar memakai session +
> CSRF. Frontend mengirim header `X-CSRF-TOKEN`.

```
POST /api/showtimes/{showtime}/lock-seats
Body: { "seat_ids": [1, 2, 3] }
→ 200 { locked: [...], ttl: 600 } | 409 { locked, failed[] }

POST /api/showtimes/{showtime}/release-seats
Body: { "seat_ids": [...] }
```

### Booking (auth)

| Method | Route | Nama | Fungsi |
|--------|-------|------|--------|
| GET | `/booking/showtimes/{id}/seats` | `booking.seats` | Pilih kursi (auth) |
| GET | `/booking/showtimes/{id}/checkout` | `booking.checkout` | Halaman checkout |
| POST | `/booking/showtimes/{id}/checkout` | `booking.checkout.process` | Buat booking pending |
| POST | `/booking/confirm/{code}` | `booking.confirm` | Konfirmasi lunas (idempotent) |
| POST | `/booking/pay/{code}` | `booking.pay` | Ambil ulang Snap token (resume) |
| GET | `/booking/success/{code}` | `booking.success` | Halaman sukses |
| GET | `/booking/pending/{code}` | `booking.pending` | Halaman menunggu bayar |
| GET | `/booking/ticket/{code}` | `booking.ticket` | Download PDF tiket |
| POST | `/midtrans/notification` | `midtrans.notification` | Webhook (tanpa auth) |

## Konkurensi Kursi (Redis Lock)

- Lock key: `lock:showtime:{id}:seat:{seat_id}`, value = `user_id`.
- Set dengan `SET NX EX 600` (TTL 10 menit). Hanya pemilik lock yang boleh release.
- Kursi yang sudah dibooking (booking `pending`/`paid`) **tidak bisa dikunci ulang**
  (`already_booked`) — dicek ulang di `process()` (race condition safe).
- Saat booking dibuat (DB transaction), lock dilepas.

## Checkout (`CheckoutController::process`)

1. Validasi: `seat_ids` (1–8), `snack_items[]`, `name/email/phone`.
2. Cek kursi valid, belum terisi, dan lock masih milik user.
3. Hitung `subtotal` = jumlah kursi × harga; **diskon member 10%** (role `customer`);
   `snack_total` dari menu aktif.
4. **DB transaction**:
   - `Booking` status `pending`; kode `EC-XXXXXXXX` (`generateBookingCode()`);
     jika ada snack → `food_pickup_code` `FM-XXXXXX` (`generateFoodPickupCode()`).
   - `BookingSeat` tiap kursi (`price_at_purchase`).
   - `BookingSnack` tiap menu (`snack_name`, `price_at_purchase`, `quantity`).
   - Lepas Redis lock.
5. `MidtransService::createSnapToken()` → JSON `{ snap_token, total_amount, midtrans_configured }`.

## Midtrans Snap & Mock Mode

- Key dari `config/midtrans.php` (`MIDTRANS_*`). `custom_expiry` = **15 menit**.
- **Mock mode**: jika key kosong → `mock-snap-token-...`, `midtrans_configured=false`.
  Frontend mendeteksi ini → langsung redirect ke halaman sukses (tanpa modal Snap).
- Dengan key sandbox → modal Snap asli; callback:
  `onSuccess` → `booking.confirm` → `booking.success`; `onPending` → `booking.pending`;
  `onError`/`onClose` → pesan ke user.

## Konfirmasi & Status Booking

- `confirm` (auth, pemilik): `pending → paid` (**idempotent**), set `paid_at`, dan jika
  ada snack → `food_status = waiting`. Lalu kirim **email tiket (PDF)** dan **WhatsApp**.
- `notification` (webhook Midtrans, signature diverifikasi `Midtrans\Notification`):
  - `settlement`/`capture` → `markAsPaid()`
  - `expire` → `expired`
  - `cancel`/`deny`/`failure` → `cancelled`
- **Auto-expire**: `Booking::expireStalePending()` memindahkan booking `pending` yang
  berumur > 15 menit ke `expired` (dipanggil "lazy" saat akses terkait). Saat booking
  pending dianggap expired, `MidtransService::expireTransaction()` ikut menggagalkan
  transaksi di Midtrans.
- `pending` page: jika sudah lunas → redirect ke `success`; jika expired → redirect ke
  `my-tickets` dengan pesan. Tombol "Lanjut Bayar" memanggil `booking.pay` (Snap token baru).

## Tiket & Pengiriman

- **PDF**: `booking/ticket.blade.php`, A5 landscape via dompdf; hanya setelah `paid`,
  hanya pemilik/admin. Dipakai juga sebagai lampiran email.
- **Email**: `BookingTicketMail` (lampiran PDF). Dikirim sinkron — tidak bergantung worker.
- **WhatsApp (Fonnte)**: pesan teks berisi kode booking, film, studio, jadwal, kursi,
  menu F&B, **kode ambil makanan**, dan total → ke `customer_phone`. Otomatis dilewati
  jika tidak terkonfigurasi.

Detail: [09-notifications.md](09-notifications.md).

## F&B (Makanan & Minuman)

- Dipilih saat checkout (menu aktif, `is_active = true`).
- Setelah lunas, pesanan masuk **dashboard Loket F&B** dengan kode ambil
  `FM-XXXXXX` (sinkron dengan kode yang dikirim ke WA).
- Petugas menandai **selesai** saat pelanggan mengambil. Detail: [08-admin-fnb.md](08-admin-fnb.md).

## Member Discount

- 10% off untuk user role `customer` (harga kursi, bukan snack):
  `round(subtotal * 0.1)`.

## Environment Variables (Midtrans)

```env
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
```

Key didapat dari dashboard Midtrans (sandbox: https://dashboard.sandbox.midtrans.com →
Settings → Access Keys).

## Testing

```bash
php artisan test --filter=BookingTicketTest
php artisan test --filter=SeatLockTest
```

Cakupan: konfirmasi idempotent, webhook, PDF/email, lock kursi (owner/lainnya), auto-expire.