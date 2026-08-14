Halo {{ $booking->customer_name }},

Terima kasih! Pembayaran tiket Anda telah berhasil dikonfirmasi.

Berikut detail pemesanan Anda:

Kode Booking : {{ $booking->booking_code }}
Film         : {{ $booking->showtime->movie->title }}
Studio       : {{ $booking->showtime->studio->name }}
Tanggal      : {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('l, d F Y') }}
Waktu        : {{ \Carbon\Carbon::parse($booking->showtime->start_time)->format('H:i') }} WIB
Kursi        : {{ $booking->bookingSeats->pluck('seat.label')->implode(', ') }}
@if ($booking->bookingSnacks->isNotEmpty())
Makanan      : {{ $booking->bookingSnacks->map(fn ($bs) => $bs->snack_name.' x'.$bs->quantity)->implode(', ') }}
Kode Ambil   : {{ $booking->food_pickup_code }} (tunjukkan di kounter makanan)
@endif
Total        : Rp {{ number_format($booking->total_amount, 0, ',', '.') }}

Tiket PDF terlampir pada email ini. Silakan tunjukkan pada petugas di loket bioskop saat masuk.

Terima kasih telah memesan tiket di E-Cinema.
