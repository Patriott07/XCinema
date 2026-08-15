# 08 — Admin Dashboard & Loket F&B

Dokumen ini menjelaskan dua area operasional: dashboard admin (analitik) dan dashboard
Loket F&B untuk petugas. Keduanya memakai Vue-less frontend (Blade + Alpine + Chart.js).

## 1. Dashboard Admin (`/admin/dashboard`)

Route: `admin.dashboard`, middleware `auth + admin`. Controller: `Admin\DashboardController`.

### Kartu Statistik
| Kartu | Isi |
|-------|-----|
| Revenue Hari Ini | Total `total_amount` booking `paid` dengan `paid_at` hari ini + jumlah tiket lunas |
| Pending Orders | Nilai + jumlah booking `pending` (menunggu bayar) |
| Expired/Cancelled | Nilai + jumlah tiket "hilang" (potential revenue yang gagal) |
| Now Showing | Jumlah film aktif + rata-rata okupansi studio |

### Grafik
- **Cashflow per status** (bar): Paid / Pending / Expired (jumlah uang per status).
- **Penjualan per format** (donut): revenue `paid` dikelompokkan `projection_type`
  (2D/3D/IMAX; fallback 2D).

### Insight (`analytics`)
- `avg_occupancy` — % kursi terisi dari jadwal mendatang.
- `revenue_today`, `active_movies`, `pending_count`, `pending_amount`.
- `unsold_prime_seats` — kursi prime (tengah baris/kolom) belum terisi.
- `weekend_projection` — estimasi revenue akhir pekan (rata-rata 7 hari × 1.35).

### Booking Terbaru
8 booking terakhir (user, film, studio, kursi) di tabel bawah.

## 2. Manajemen Booking Admin (`/admin/bookings`)

`Admin\BookingManagementController` — CRUD penuh + fitur khusus:

- **Filter & search**: status (`paid/pending/expired/cancelled`), search kode/nama/email.
- **Ekspor CSV**: tombol export mengikuti filter aktif → file `bookings-{timestamp}.csv`.
- **Booking manual**: form create/edit memilih showtime → **seat map interaktif** (JSON
  `seatMap`) → pilih kursi (1–30). Deteksi konflik kursi otomatis (`takenSeatLabels`).
  Status bisa `paid`/`pending`; jika paid, `paid_at` di-set.
- **Cancel**: hanya booking `pending` yang bisa dibatalkan.
- **Hapus**: menghapus booking beserta `booking_seats` & `booking_snacks`.

## 3. Kelola User (`/admin/users`)

`AdminUserController` — CRUD user. Role yang valid: **`customer`, `staff`, `admin`**.
Tampilan menampilkan badge per role (mis. "Staff F&B"). Staff diarahkan ke `/fnb` saat login.

## 4. Dashboard Loket F&B (`/fnb`)

Route: `fnb.dashboard`/`fnb.orders`/`fnb.orders.complete`, middleware `auth + staff`.
Controller: `FnbController`.

### Data yang Ditampilkan
Pesanan = booking `paid` **dan** `food_pickup_code` tidak null. Status:
- `waiting` → `food_status = waiting` **atau null**
- `completed` → `food_status = completed`

### Fitur Frontend (Alpine `fnbDashboard()`)
- **Polling live** tiap 8 detik → `/fnb/orders` (Accept: JSON). Toast muncul saat jumlah
  antrean naik (pesanan baru).
- **Bell notification**: badge = jumlah waiting; dropdown menampilkan pesanan waiting terbaru.
- **Filter status**: tab Menunggu / Selesai / Semua dengan counter.
- **Live search**: kode ambil `FM-...` atau nama pelanggan, debounce 400ms.
- **Kartu pesanan**: kode ambil, nama, film, total, waktu `paid_at` (diffForHumans).
- **Detail panel**: info penerima + film, daftar menu (nama, qty, subtotal), tombol
  **"Pesanan Selesai"** (`POST fnb.orders.complete`) dan **"Kembali ke Daftar"**.

### Payload API
`GET /fnb/orders?status=&search=` →
```json
{
  "orders": [{ "id", "code", "booking_code", "customer_name", "customer_phone",
               "movie_title", "snack_total", "total_amount", "status", "paid_at", "items": [...] }],
  "stats": { "waiting": 0, "completed": 0, "total": 0 }
}
```

`POST /fnb/orders/{booking}/complete` → `{ success, message, stats }`; 404 jika pesanan
tanpa snack.

## 5. Alur Lengkap F&B (end-to-end)

1. Customer memilih snack di checkout → booking `pending` dengan `food_pickup_code`.
2. Pembayaran lunas → `food_status = waiting` → kode ambil dikirim ke WhatsApp & email.
3. Muncul di dashboard loket (polling otomatis + toast).
4. Pelanggan menunjukkan kode → petugas cari (search/filter) → lihat detail → **Selesai**.
5. Pesanan pindah ke tab "Selesai"; count waiting berkurang.