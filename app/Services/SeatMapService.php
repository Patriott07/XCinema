<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Showtime;
use Illuminate\Support\Facades\Redis;

class SeatMapService
{
    /**
     * Susun peta status kursi untuk sebuah jadwal tayang.
     *
     * - sold   : seat milik booking berstatus PAID
     * - locked : seat milik booking berstatus PENDING (menunggu bayar) ATAU dikunci Redis
     * - available : selain itu
     *
     * @return array<string, array<int, array{id:int,label:string,status:string}>>
     */
    public function forShowtime(Showtime $showtime): array
    {
        Booking::expireStalePending();

        $activeBookings = Booking::activeForShowtime($showtime->id)
            ->with('bookingSeats')
            ->get();

        $soldSeatIds = $activeBookings
            ->where('status', Booking::STATUS_PAID)
            ->flatMap(fn (Booking $b) => $b->bookingSeats->pluck('seat_id'))
            ->unique()
            ->flip();

        $pendingSeatIds = $activeBookings
            ->where('status', Booking::STATUS_PENDING)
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
                $pendingSeatIds->has($seat->id) => 'locked',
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

    /**
     * ID kursi yang sedang tidak tersedia (sudah dibooking/terjual/dikunci).
     */
    public function occupiedSeatIds(int $showtimeId): array
    {
        return Booking::activeForShowtime($showtimeId)
            ->with('bookingSeats')
            ->get()
            ->flatMap(fn (Booking $b) => $b->bookingSeats->pluck('seat_id'))
            ->unique()
            ->values()
            ->all();
    }
}