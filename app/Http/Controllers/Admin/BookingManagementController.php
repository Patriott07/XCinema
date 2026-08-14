<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingManagementController extends Controller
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

    /**
     * Ekspor daftar booking (sesuai filter aktif) ke file CSV.
     */
    public function export(Request $request): Response
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search'));

        $bookings = Booking::with(['showtime.movie', 'showtime.studio', 'bookingSeats'])
            ->when($status && in_array($status, [Booking::STATUS_PAID, Booking::STATUS_PENDING, Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Invoice', 'Nama', 'Email', 'Telepon', 'Film', 'Studio', 'Jadwal', 'Kursi', 'Total', 'Status', 'Dibuat']);

        foreach ($bookings as $booking) {
            fputcsv($handle, [
                $booking->booking_code,
                $booking->customer_name,
                $booking->customer_email,
                $booking->customer_phone,
                $booking->showtime?->movie?->title,
                $booking->showtime?->studio?->name,
                $booking->showtime ? $booking->showtime->show_date.' '.$booking->showtime->start_time : '',
                $booking->bookingSeats->pluck('seat_label')->implode(', '),
                $booking->total_amount,
                strtoupper($booking->status),
                $booking->created_at->format('d M Y H:i'),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'bookings-'.now()->format('Ymd-His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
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
