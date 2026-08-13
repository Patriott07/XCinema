<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Showtime;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;

class SeatSelectionController extends Controller
{
    private const LOCK_TTL = 600;

    public function seats(int $showtimeId): View
    {
        $showtime = Showtime::with(['movie', 'studio.seats'])->find($showtimeId);

        if (! $showtime) {
            throw new ModelNotFoundException('Jadwal tayang tidak ditemukan.');
        }

        $seats = $this->seatMap($showtime);

        return view('booking.seats', [
            'showtime' => $showtime,
            'seats' => $seats,
        ]);
    }

    public function lockSeats(Request $request, int $showtimeId): JsonResponse
    {
        $request->validate([
            'seat_ids' => 'required|array|min:1|max:8',
            'seat_ids.*' => 'integer|exists:seats,id',
        ]);

        $showtime = Showtime::with('studio.seats')->find($showtimeId);

        if (! $showtime) {
            return response()->json(['message' => 'Jadwal tidak ditemukan'], 404);
        }

        $locked = [];
        $failed = [];

        foreach ($request->seat_ids as $seatId) {
            $key = "lock:showtime:{$showtimeId}:seat:{$seatId}";
            $lockOwner = Redis::get($key);

            if ($lockOwner) {
                if ($lockOwner !== (string) auth()->id()) {
                    $failed[] = ['seat_id' => $seatId, 'reason' => 'locked_by_other'];
                    continue;
                }
            }

            $lockSet = Redis::set($key, (string) auth()->id(), 'EX', self::LOCK_TTL, 'NX');

            if ($lockSet || $lockOwner === (string) auth()->id()) {
                $locked[] = $seatId;
            } else {
                $failed[] = ['seat_id' => $seatId, 'reason' => 'lock_failed'];
            }
        }

        if (!empty($failed)) {
            return response()->json([
                'message' => 'Beberapa kursi gagal dikunci',
                'locked' => $locked,
                'failed' => $failed,
            ], 409);
        }

        return response()->json([
            'message' => 'Kursi berhasil dikunci',
            'locked' => $locked,
            'ttl' => self::LOCK_TTL,
        ]);
    }

    public function releaseSeats(Request $request, int $showtimeId): JsonResponse
    {
        $request->validate([
            'seat_ids' => 'required|array|min:1',
            'seat_ids.*' => 'integer|exists:seats,id',
        ]);

        foreach ($request->seat_ids as $seatId) {
            $key = "lock:showtime:{$showtimeId}:seat:{$seatId}";
            $lockOwner = Redis::get($key);

            if ($lockOwner === (string) auth()->id()) {
                Redis::del($key);
            }
        }

        return response()->json(['message' => 'Kursi dilepaskan']);
    }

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
