# 05 — Fitur Lengkap (Feature Matrix)

Daftar fitur aplikasi E-Cinema dikelompokkan per audiens. Ini adalah **source of truth**
fitur — jika ada fitur baru, dokumen ini wajib diperbarui.

## Publik (tanpa login)

| Fitur | Keterangan |
|-------|------------|
| Beranda | Hero, Now Showing, Upcoming, statistik bioskop |
| Detail film | Poster, sinopsis, rating, proyeksi, trailer (modal), galeri (lightbox), jadwal 7 hari |
| Denah kursi | Lihat status kursi (tersedia/sold/locked) secara read-only |
| Register / Login | Dengan live password checklist |
| (Guest klik kursi) | Diarahkan ke login untuk lanjut |

## Customer (login)

| Fitur | Keterangan |
|-------|------------|
| Pilih kursi | Lock Redis real-time, TTL 10 menit, anti-dobel booking |
| Checkout | Isi data diri + pilih F&B, ringkasan order sticky |
| Diskon member | 10% off harga tiket (role customer) |
| Pembayaran | Midtrans Snap (modal), mode mock untuk dev tanpa key |
| Resume pembayaran | Booking pending bisa lanjut bayar via halaman pending |
| Auto-expire | Booking pending > 15 menit otomatis expired + transaksi Midtrans digagalkan |
| Tiket PDF | Download setelah lunas (A5 landscape) |
| Tiket via email | PDF terkirim otomatis saat lunas |
| Tiket via WhatsApp | Info tiket + kode ambil F&B terkirim ke nomor HP |
| Tiket Saya | Daftar semua booking milik user (status per pesanan) |
| Edit profil | Ubah nama, email, HP, dan ganti password |
| F&B pickup code | Kode `FM-XXXXXX` unik untuk mengambil makanan |

## Staff F&B (role `staff`)

| Fitur | Keterangan |
|-------|------------|
| Dashboard loket | `/fnb`, statistik antrean (menunggu/selesai/total) |
| Live notification | Polling 8 detik; badge bell + dropdown; toast saat pesanan baru |
| Filter status | Menunggu / Selesai / Semua (dengan counter) |
| Live search | Cari kode ambil `FM-...` atau nama pelanggan (debounce 400ms) |
| Detail pesanan | Penerima, film, daftar menu + qty + subtotal |
| Tandai selesai | Tombol "Pesanan Selesai" + kembali ke daftar |
| (Admin juga bisa akses loket) | `isFnbStaff()` = staff atau admin |

## Admin

| Fitur | Keterangan |
|-------|------------|
| Dashboard analytics | Revenue hari ini, tiket lunas, pending, expired/cancelled, film aktif, okupansi |
| Grafik | Cashflow per status (Chart.js) + penjualan per format (donut) |
| Insight | Kursi prime belum terisi, proyeksi pendapatan akhir pekan, booking terbaru |
| Kelola film | CRUD halaman penuh, upload trailer file/YouTube, poster, galeri, proyeksi |
| Kelola jadwal | CRUD showtime (film, studio, tanggal, jam, harga) |
| Kelola snack | CRUD menu F&B (harga, emoji, foto, aktif/nonaktif) |
| Kelola booking | CRUD manual + seat map interaktif, cancel booking pending |
| Ekspor CSV | Unduh daftar booking sesuai filter (status/search) |
| Seat map (admin) | JSON endpoint untuk form booking manual |
| Kelola user | CRUD, atur role customer/staff/admin, badge "Staff F&B" |

## Sistem (lintas peran)

| Fitur | Keterangan |
|-------|------------|
| Redis caching katalog | `movies:now_showing`, `movies:upcoming`, TTL 1 jam, flush saat admin ubah film |
| Seat locking | `SET NX EX 600` per (showtime, seat), release hanya oleh pemilik |
| Status kursi | `sold` / `locked` / `available` (source of truth: `SeatMapService`) |
| Webhook Midtrans | Signature diverifikasi; settlement/capture/expire/cancel/deny/failure |
| Kode unik | Booking `EC-...`, F&B pickup `FM-...` |
| Role & middleware | `auth`, `admin`, `staff`; redirect per role setelah login |
| Notifikasi | Email (PDF), WhatsApp (Fonnte), bell loket (polling) |
| Desain | Tailwind v4 token (lime/dark-green), AOS scroll animation, lucide icons |
| Testing | 87 test / 275 assertions (SQLite in-memory)