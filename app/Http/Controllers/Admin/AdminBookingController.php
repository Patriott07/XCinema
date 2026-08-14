<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBookingController extends Controller
{
    public function index(Request $request): View
    {
        Booking::expireStalePending();

        $status = $request->input('status');
        $search = trim((string) $request->input('search'));

        $bookings = Booking::with(['user', 'showtime.movie', 'showtime.studio'])
            ->when($status && in_array($status, [Booking::STATUS_PAID, Booking::STATUS_PENDING, Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['user', 'showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks']);

        return view('admin.bookings.show', ['booking' => $booking]);
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return redirect()->route('admin.bookings.show', $booking)
                ->with('status', 'Hanya pemesanan berstatus menunggu yang dapat dibatalkan.');
        }

        $booking->update(['status' => Booking::STATUS_CANCELLED]);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('status', 'Pemesanan '.$booking->booking_code.' berhasil dibatalkan.');
    }
}
