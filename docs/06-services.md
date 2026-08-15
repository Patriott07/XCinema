# 06 — Service Layer

Service layer berisi logika bisnis yang dipakai lintas controller. Semua ada di `app/Services/`.
Seputar CRUD biasa (create/read/update/delete) tetap di controller; **perilaku khusus** ada di
service.

## `MidtransService`

Wrapper Midtrans Snap untuk semua pembayaran.

| Method | Keterangan |
|--------|------------|
| `createSnapToken(Booking)` | Bangun item_details (kursi + snack), customer_details, `custom_expiry` 15 menit → Snap token. Kembali ke **mock token** jika gagal/key kosong. |
| `getClientKey()` | Client key untuk frontend (modal Snap). |
| `isConfigured()` | `server_key` & `client_key` terisi? |
| `expireTransaction(orderId)` | Gagalkan transaksi di Midtrans (dipakai saat booking pending expired). Tidak fatal jika gagal (mis. transaksi sudah settlement). |

Konfigurasi: `config/midtrans.php` dari env `MIDTRANS_*`. `member_discount_percent = 10`
(harga kursi untuk role customer).

## `WhatsAppService`

Mengirim tiket via WhatsApp gateway **Fonnte** (REST).

| Method | Keterangan |
|--------|------------|
| `isConfigured()` | Token `WHATSAPP_FONNTE_TOKEN` terisi? |
| `sendMessage(target, message, mediaUrl?)` | POST `https://api.fonnte.com/send` (Authorization token, form-data). True hanya jika response `status === true`. Semua kegagalan di-log, tidak melempar exception. |
| `sendTicket(Booking, mediaUrl?)` | Kirim pesan tiket ke `customer_phone`; dilewati jika nomor kosong. |
| `ticketMessage(Booking)` | Susun pesan: kode booking, film, studio, jadwal, kursi, F&B + **kode ambil**, total. |

Konfigurasi: `config/whatsapp.php` (provider, token, base_url, timeout). Parameter `mediaUrl`
siap dipakai nanti untuk mengirim PDF tiket.

## `MovieCatalogService`

Caching katalog film di Redis agar beranda tidak membebani MySQL.

| Method | Keterangan |
|--------|------------|
| `nowShowing()` | Film `now_showing` + `withCount('showtimes')`, cache key `movies:now_showing` (TTL 3600). |
| `upcoming()` | Film `upcoming`, cache key `movies:upcoming`. |
| `flush()` | Hapus kedua key; dipanggil admin saat film berubah. |

## `SeatMapService`

Satu-satunya sumber kebenaran status kursi di peta.

| Method | Keterangan |
|--------|------------|
| `forShowtime(Showtime)` | Bangun map `row → col → {id, label, status}`. Status: `sold` (booking paid), `locked` (booking pending **atau** key Redis ada), `available` (sisanya). Memanggil `expireStalePending()` dulu. |
| `occupiedSeatIds(showtimeId)` | ID kursi yang dipakai booking aktif (untuk validasi lock/checkout). |

## Catatan Arsitektur

- Controller **tidak** menyimpan logika bisnis berat — delegasikan ke service.
- Service menerima model/param, mengembalikan data/boolean; **tidak** berurusan dengan
  HTTP request/response (kecuali `sendMessage` yang memang integrasi eksternal).
- Error integrasi eksternal (Midtrans/Fonnte) di-catch dan di-log, tidak menggagalkan flow
  utama (e.g. WA gagal tidak membatalkan pembayaran).