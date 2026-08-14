<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Showtime;
use App\Services\SeatMapService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\View\View;

class ShowtimeController extends Controller
{
    /**
     * Halaman denah kursi untuk sebuah jadwal tayang.
     *
     * Menggunakan view yang sama dengan alur booking (booking.seats) sehingga
     * user mendapat pengalaman pilih kursi interaktif + ringkasan pesanan.
     */
    public function seats(int $showtimeId, SeatMapService $seatMap): View
    {
        $showtime = Showtime::with(['movie', 'studio.seats'])->find($showtimeId);

        if (! $showtime) {
            throw new ModelNotFoundException('Jadwal tayang tidak ditemukan.');
        }

        return view('booking.seats', [
            'showtime' => $showtime,
            'seats' => $seatMap->forShowtime($showtime),
        ]);
    }
}
