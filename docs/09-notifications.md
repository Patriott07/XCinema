# 09 — Notifikasi & Pengiriman Tiket

Tiga saluran notifikasi di E-Cinema: **email** (tiket PDF), **WhatsApp** (info tiket +
kode ambil), dan **bell loket F&B** (pesanan baru). Semua dipicu saat pembayaran lunas.

## Kapan Dikirim?

Pemicu tunggal: `CheckoutController::markAsPaid()` — dipanggil dari `confirm`
(halaman frontend setelah Snap sukses / mode demo) **dan** webhook Midtrans
(`settlement`/`capture`). Method ini **idempotent**, jadi tidak ada kirim ganda.

```
markAsPaid(booking)
 ├─ status → paid, paid_at → now, food_status → waiting (jika ada snack)
 ├─ sendTicketEmail()      → email PDF (sinkron, error di-log)
 └─ sendTicketWhatsApp()   → WhatsApp (jika terkonfigurasi)
```

## 1. Email Tiket (PDF)

| Komponen | File |
|----------|------|
| Mailable | `app/Mail/BookingTicketMail.php` |
| View email | `resources/views/emails/booking-ticket.blade.php` |
| View PDF | `resources/views/booking/ticket.blade.php` (A5 landscape, dompdf) |

- Dikirim ke `customer_email` (fallback email user). Lampiran: PDF `tiket-{code}.pdf`.
- Pengiriman **sinkron** (`Mail::send`) — tidak bergantung queue worker.

### Setup agar email benar-benar terkirim
`.env` default `MAIL_MAILER=log` → email hanya ditulis ke `storage/logs/laravel.log`.
Untuk produksi/tes nyata:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com   # contoh Brevo (300/hari gratis)
MAIL_PORT=587
MAIL_USERNAME=your_smtp_key
MAIL_PASSWORD=your_smtp_key
MAIL_FROM_ADDRESS=tiket@bioskop.test
MAIL_FROM_NAME="E-Cinema"
```

Lalu `php artisan config:cache`. Provider alternatif: Resend (3.000/hari gratis),
SMTP2GO; untuk tes lokal: Mailtrap (email dicegat, tidak benar-benar terkirim).

## 2. WhatsApp Tiket (Fonnte)

| Komponen | File |
|----------|------|
| Service | `app/Services/WhatsAppService.php` |
| Config | `config/whatsapp.php` |
| Integrasi | `CheckoutController::sendTicketWhatsApp()` |

- Dikirim ke `customer_phone` (input saat checkout).
- Pesan berisi: kode booking, film, studio, jadwal, kursi, menu F&B + **kode ambil
  (`FM-...`)**, total.
- Jika `WHATSAPP_FONNTE_TOKEN` kosong → otomatis dilewati (log debug), pembayaran tetap jalan.

### Setup Fonnte
1. Daftar https://fonnte.com → dashboard → salin token API.
2. `.env`: `WHATSAPP_FONNTE_TOKEN=<token>` → `php artisan config:cache`.
3. Tes: checkout sampai lunas, cek nomor HP tujuan.

> Parameter `mediaUrl` di `sendTicket()` sudah tersedia untuk mengirim **PDF** tiket
> lewat Fonnte (butuh URL publik ke file PDF).

## 3. Bell Notifikasi Loket F&B

- Frontend `fnbDashboard()` di `resources/views/fnb/dashboard.blade.php`.
- **Polling** `GET /fnb/orders` setiap 8 detik.
- Badge bell = jumlah pesanan `waiting`.
- **Toast** muncul saat count waiting naik (pesanan baru masuk).
- Dropdown menampilkan pesanan waiting terbaru.

## 4. Prinsip Desain

- **Non-blocking**: kegagalan email/WA tidak pernah menggagalkan pembayaran — cukup log.
- **Idempotent**: pemicu hanya sekali per booking (markAsPaid aman dipanggil ulang).
- **Konfigurable**: tanpa token/key, fitur non-aktif secara default (mock/lewati), bukan error.