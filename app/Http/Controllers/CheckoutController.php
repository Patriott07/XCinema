<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Showtime;
use App\Services\MidtransService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const LOCK_TTL = 600;

    public function show(Request $request, int $showtimeId): View
    {
        $showtime = Showtime::with(['movie', 'studio'])->find($showtimeId);

        if (! $showtime) {
            throw new ModelNotFoundException('Jadwal tayang tidak ditemukan.');
        }

        $stored = session('selected_seats', []);
        $seatIds = $stored['ids'] ?? [];

        if (empty($seatIds)) {
            return redirect()->route('booking.seats', $showtimeId)
                ->with('error', 'Belum ada kursi yang dipilih.');
        }

        $seats = Seat::whereIn('id', $seatIds)->get();
        $invalidLocks = [];

        foreach ($seats as $seat) {
            $key = "lock:showtime:{$showtimeId}:seat:{$seat->id}";
            $owner = Redis::get($key);
            if ($owner !== (string) Auth::id()) {
                $invalidLocks[] = $seat->label;
            }
        }

        if (!empty($invalidLocks)) {
            return redirect()->route('booking.seats', $showtimeId)
                ->with('error', 'Kunci kursi tidak valid atau sudah kadaluarsa: ' . implode(', ', $invalidLocks));
        }

        $subtotal = $seats->count() * $showtime->price;
        $discount = Auth::user()->role === 'customer' ? round($subtotal * 0.1) : 0;
        $total = $subtotal - $discount;

        return view('booking.checkout', [
            'showtime' => $showtime,
            'seats' => $seats,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ]);
    }

    public function process(Request $request, int $showtimeId, MidtransService $midtrans): RedirectResponse
    {
        $request->validate([
            'seat_ids' => 'required|array|min:1|max:8',
            'seat_ids.*' => 'integer|exists:seats,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $showtime = Showtime::with(['movie', 'studio'])->find($showtimeId);

        if (! $showtime) {
            return back()->with('error', 'Jadwal tidak ditemukan.');
        }

        $seats = Seat::whereIn('id', $request->seat_ids)->get();

        if ($seats->count() !== count($request->seat_ids)) {
            return back()->with('error', 'Beberapa kursi tidak valid.');
        }

        foreach ($seats as $seat) {
            $key = "lock:showtime:{$showtimeId}:seat:{$seat->id}";
            $owner = Redis::get($key);
            if ($owner !== (string) Auth::id()) {
                return back()->with('error', 'Kunci kursi ' . $seat->label . ' tidak valid atau sudah dilepaskan.');
            }
        }

        $bookingCode = 'EC-' . Str::upper(Str::random(8));
        $subtotal = $seats->count() * $showtime->price;
        $discount = Auth::user()->role === 'customer' ? round($subtotal * 0.1) : 0;
        $total = $subtotal - $discount;

        try {
            DB::beginTransaction();

            $booking = Booking::create([
                'code' => $bookingCode,
                'user_id' => Auth::id(),
                'showtime_id' => $showtimeId,
                'status' => Booking::STATUS_PENDING,
                'total_price' => $total,
                'discount_amount' => $discount,
                'customer_name' => $request->name,
                'customer_email' => $request->email,
                'customer_phone' => $request->phone,
                'expired_at' => now()->addMinutes(15),
            ]);

            foreach ($seats as $seat) {
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'seat_id' => $seat->id,
                    'price' => $showtime->price,
                ]);

                $key = "lock:showtime:{$showtimeId}:seat:{$seat->id}";
                Redis::del($key);
            }

            DB::commit();

            $snapToken = $midtrans->createSnapToken($booking->load('movie', 'studio', 'user', 'bookingSeats.seat'));

            return view('booking.checkout', [
                'showtime' => $showtime,
                'seats' => $seats,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'booking' => $booking,
                'snapToken' => $snapToken,
                'clientKey' => $midtrans->getClientKey(),
                'midtransConfigured' => $midtrans->isConfigured(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pemesanan: ' . $e->getMessage());
        }
    }

    public function success(string $code): View
    {
        $booking = Booking::with(['movie', 'studio', 'bookingSeats.seat'])->where('code', $code)->firstOrFail();
        return view('booking.success', ['booking' => $booking]);
    }

    public function pending(string $code): View
    {
        $booking = Booking::with(['movie', 'studio', 'bookingSeats.seat'])->where('code', $code)->firstOrFail();
        return view('booking.pending', ['booking' => $booking]);
    }
}
