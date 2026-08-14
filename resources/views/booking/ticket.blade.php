<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tiket {{ $booking->booking_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            color: #062F28;
        }
        .ticket {
            width: 100%;
            border: 2px solid #062F28;
            border-radius: 16px;
            overflow: hidden;
        }
        .header {
            background: #062F28;
            color: #9FE870;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand { font-size: 22px; font-weight: bold; }
        .brand .logo {
            display: inline-block;
            background: #9FE870;
            color: #062F28;
            border-radius: 8px;
            width: 28px;
            height: 28px;
            text-align: center;
            line-height: 28px;
            margin-right: 8px;
            font-weight: bold;
        }
        .code { font-size: 15px; font-weight: bold; }
        .code span { color: #fff; }
        .body { padding: 18px 20px; }
        .title { font-size: 20px; font-weight: bold; margin-bottom: 2px; }
        .sub { font-size: 12px; color: #6b7280; margin-bottom: 12px; }
        table.info { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.info td { padding: 5px 0; vertical-align: top; }
        table.info td.k { color: #6b7280; width: 42%; }
        table.info td.v { font-weight: bold; }
        .seats {
            margin-top: 12px;
            border-top: 2px dashed #d1d5db;
            padding-top: 12px;
        }
        .seat-chip {
            display: inline-block;
            background: #9FE870;
            border: 1px solid #062F28;
            border-radius: 6px;
            padding: 4px 10px;
            margin: 0 4px 4px 0;
            font-size: 13px;
            font-weight: bold;
        }
        .footer {
            background: #f3f4f6;
            padding: 12px 20px;
            font-size: 11px;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 2px dashed #d1d5db;
        }
        .paid {
            display: inline-block;
            background: #062F28;
            color: #9FE870;
            border-radius: 6px;
            padding: 4px 12px;
            font-size: 13px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <div class="brand"><span class="logo">E</span>E-Cinema</div>
            <div class="code">Kode Booking <span>{{ $booking->booking_code }}</span></div>
        </div>

        <div class="body">
            <div class="title">{{ $booking->showtime->movie->title }}</div>
            <div class="sub">{{ $booking->showtime->studio->name }} &middot; Reguler 2D</div>

            <table class="info">
                <tr>
                    <td class="k">Tanggal</td>
                    <td class="v">{{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('l, d F Y') }}</td>
                </tr>
                <tr>
                    <td class="k">Jam Tayang</td>
                    <td class="v">{{ \Carbon\Carbon::parse($booking->showtime->start_time)->format('H:i') }} WIB</td>
                </tr>
                <tr>
                    <td class="k">Nama Pemesan</td>
                    <td class="v">{{ $booking->customer_name }}</td>
                </tr>
                <tr>
                    <td class="k">Total Dibayar</td>
                    <td class="v">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                </tr>
            </table>

            <div class="seats">
                <strong style="font-size:12px;color:#6b7280;">KURSI</strong>
                <div style="margin-top:6px;">
                    @foreach ($booking->bookingSeats as $bs)
                        <span class="seat-chip">{{ $bs->seat_label }}</span>
                    @endforeach
                </div>
            </div>

            @if ($booking->bookingSnacks->isNotEmpty())
                <div class="seats">
                    <strong style="font-size:12px;color:#6b7280;">PESANAN MAKANAN</strong>
                    <table style="width:100%;border-collapse:collapse;font-size:12px;margin-top:6px;">
                        @foreach ($booking->bookingSnacks as $bsnack)
                            <tr>
                                <td style="padding:3px 0;">{{ $bsnack->snack_name }} <span style="color:#6b7280;">&times;{{ $bsnack->quantity }}</span></td>
                                <td style="text-align:right;font-weight:bold;">Rp {{ number_format($bsnack->price_at_purchase * $bsnack->quantity, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td style="padding:5px 0;border-top:1px solid #d1d5db;">Kode Ambil Makanan</td>
                            <td style="text-align:right;border-top:1px solid #d1d5db;font-weight:bold;">{{ $booking->food_pickup_code }}</td>
                        </tr>
                    </table>
                </div>
            @endif
        </div>

        <div class="footer">
            <span>Tunjukkan kode booking di loket bioskop saat masuk.</span>
            <span class="paid">LUNAS</span>
        </div>
    </div>
</body>
</html>
