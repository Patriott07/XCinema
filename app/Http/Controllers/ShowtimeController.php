<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Showtime;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;

class ShowtimeController extends Controller
{
    /**
     * TTL lock kursi (detik) = 10 menit, sinkron dengan Fase 4.
     */
    private const LOCK_TTL = 600;

    /**
     * Halaman denah kursi untuk sebuah jadwal tayang.
     */
    public function seats(int $showtimeId): View
    {
        $showtime = Showtime::with(['movie', 'studio.seats'])->find($showtimeId);

        if (! $showtime) {
            throw new ModelNotFoundException('Jadwal tayang tidak ditemukan.');
        }

        return view('showtimes.seats', [
            'showtime' => $showtime,
            'seats' => $this->seatMap($showtime),
        ]);
    }

    /**
     * Susun peta status kursi: sold (DB paid), locked (Redis lock), available.
     *
     * @return array<string, array<int, array{id:int,label:string,status:string}>>
     */
    private function seatMap(Showtime $showtime): array
    {
        $soldSeatIds = Booking::where('showtime_id', $showtime->id)
            ->where('status', Booking::STATUS_PAID)
            ->with('bookingSeats')
            ->get()
            ->flatMap(fn (Booking $b) => $b->bookingSeats->pluck('seat_id'))
            ->unique()
            ->flip();

        $lockedSeatIds = collect();
        foreach ($showtime->studio->seats as $seat) {
            $key = "lock:showtime:{$showtime->id}:seat:{$seat->id}";
            if (Redis::exists($key)) {
                $lockedSeatIds->push($seat->id);
            }
        }
        $lockedSeatIds = $lockedSeatIds->flip();

        $map = [];
        foreach ($showtime->studio->seats as $seat) {
            $status = match (true) {
                $soldSeatIds->has($seat->id) => 'sold',
                $lockedSeatIds->has($seat->id) => 'locked',
                default => 'available',
            };
            $map[$seat->row_number][$seat->seat_number] = [
                'id' => $seat->id,
                'label' => $seat->label,
                'status' => $status,
            ];
        }

        ksort($map);

        return $map;
    }
}
