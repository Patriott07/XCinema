<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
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

    /**
     * Form pembuatan booking manual oleh admin.
     */
    public function create(): View
    {
        return view('admin.bookings.form', [
            'booking' => null,
            'showtimes' => $this->upcomingShowtimes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedBooking($request);

        $showtime = Showtime::with('studio.seats')->findOrFail($data['showtime_id']);
        $seats = Seat::whereIn('id', $data['seats'])->get();

        if ($seats->count() !== count($data['seats'])) {
            return back()->withErrors(['seats' => 'Terdapat kursi yang tidak valid.'])->withInput();
        }

        $takenLabels = $this->takenSeatLabels($showtime->id);
        if ($seats->pluck('label')->intersect($takenLabels)->isNotEmpty()) {
            return back()->withErrors(['seats' => 'Beberapa kursi sudah dipesan. Silakan pilih ulang.'])->withInput();
        }

        $userId = User::where('email', $data['customer_email'])->value('id') ?? Auth::id();

        $booking = Booking::create([
            'booking_code' => Booking::generateBookingCode(),
            'user_id' => $userId,
            'showtime_id' => $showtime->id,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'total_amount' => $showtime->price * $seats->count(),
            'discount_amount' => 0,
            'status' => $data['status'],
            'paid_at' => $data['status'] === Booking::STATUS_PAID ? ($data['paid_at'] ?? now()) : null,
        ]);

        foreach ($seats as $seat) {
            BookingSeat::create([
                'booking_id' => $booking->id,
                'seat_id' => $seat->id,
                'seat_label' => $seat->label,
                'price_at_purchase' => $showtime->price,
            ]);
        }

        return redirect()->route('admin.bookings.show', $booking)
            ->with('status', 'Pemesanan '.$booking->booking_code.' berhasil dibuat.');
    }

    public function edit(Booking $booking): View
    {
        $booking->load(['showtime', 'bookingSeats']);

        return view('admin.bookings.form', [
            'booking' => $booking,
            'showtimes' => $this->upcomingShowtimes($booking->showtime_id),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $data = $this->validatedBooking($request, $booking);

        $showtime = Showtime::with('studio.seats')->findOrFail($data['showtime_id']);
        $seats = Seat::whereIn('id', $data['seats'])->get();

        if ($seats->count() !== count($data['seats'])) {
            return back()->withErrors(['seats' => 'Terdapat kursi yang tidak valid.'])->withInput();
        }

        $currentLabels = $booking->bookingSeats->pluck('seat_label')->flip();
        $takenLabels = $this->takenSeatLabels($showtime->id, $booking->id);
        $conflict = $seats->first(fn (Seat $seat) => $takenLabels->contains($seat->label) && ! $currentLabels->has($seat->label));

        if ($conflict) {
            return back()->withErrors(['seats' => 'Kursi '.$conflict->label.' sudah dipesan orang lain.'])->withInput();
        }

        $userId = User::where('email', $data['customer_email'])->value('id') ?? Auth::id();

        $booking->update([
            'user_id' => $userId,
            'showtime_id' => $showtime->id,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'total_amount' => $showtime->price * $seats->count(),
            'status' => $data['status'],
            'paid_at' => $data['status'] === Booking::STATUS_PAID ? ($data['paid_at'] ?? now()) : null,
        ]);

        $booking->bookingSeats()->delete();
        foreach ($seats as $seat) {
            BookingSeat::create([
                'booking_id' => $booking->id,
                'seat_id' => $seat->id,
                'seat_label' => $seat->label,
                'price_at_purchase' => $showtime->price,
            ]);
        }

        return redirect()->route('admin.bookings.show', $booking)
            ->with('status', 'Pemesanan '.$booking->booking_code.' berhasil diperbarui.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $code = $booking->booking_code;
        $booking->bookingSeats()->delete();
        $booking->bookingSnacks()->delete();
        $booking->delete();

        return redirect()->route('admin.bookings.index')
            ->with('status', 'Pemesanan '.$code.' berhasil dihapus.');
    }

    /**
     * Peta kursi untuk showtime tertentu (dipakai form booking manual).
     */
    public function seatMap(Request $request): JsonResponse
    {
        $request->validate(['showtime_id' => ['required', 'integer', 'exists:showtimes,id']]);

        $showtime = Showtime::with('studio.seats')->findOrFail($request->integer('showtime_id'));
        $taken = $this->takenSeatLabels($showtime->id);

        return response()->json([
            'success' => true,
            'showtime_id' => $showtime->id,
            'price' => $showtime->price,
            'seats' => $showtime->studio->seats->map(fn (Seat $seat) => [
                'id' => $seat->id,
                'label' => $seat->label,
                'row' => $seat->row_number,
                'taken' => $taken->contains($seat->label),
            ])->values(),
        ]);
    }

    private function upcomingShowtimes(?int $includeId = null)
    {
        return Showtime::with(['movie', 'studio'])
            ->where(function ($q) {
                $q->where('show_date', '>', now()->toDateString())
                    ->orWhere(function ($sub) {
                        $sub->whereDate('show_date', now()->toDateString())
                            ->where('start_time', '>=', now()->format('H:i'));
                    });
            })
            ->when($includeId, fn ($q) => $q->orWhere('id', $includeId))
            ->orderBy('show_date')
            ->orderBy('start_time')
            ->get();
    }

    private function validatedBooking(Request $request, ?Booking $ignore = null): array
    {
        $seatRule = ['required', 'array', 'min:1', 'max:30'];
        $seatRule[] = function (string $attr, $value, \Closure $fail) {
            foreach ($value as $id) {
                if (! is_numeric($id) || ! Seat::whereKey($id)->exists()) {
                    $fail('Terdapat kursi yang tidak valid.');
                    return;
                }
            }
        };

        return $request->validate([
            'showtime_id' => ['required', 'integer', 'exists:showtimes,id'],
            'seats' => $seatRule,
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:paid,pending'],
            'paid_at' => ['nullable', 'date'],
        ]);
    }

    private function takenSeatLabels(int $showtimeId, ?int $ignoreBookingId = null): \Illuminate\Support\Collection
    {
        return BookingSeat::query()
            ->whereHas('booking', fn ($q) => $q
                ->where('showtime_id', $showtimeId)
                ->whereNotIn('status', [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED])
                ->when($ignoreBookingId, fn ($b) => $b->where('id', '!=', $ignoreBookingId)))
            ->pluck('seat_label');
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
