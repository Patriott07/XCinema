<?php

namespace App\Http\Controllers;

use App\Mail\BookingTicketMail;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\BookingSnack;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
use App\Services\MidtransService;
use App\Services\WhatsAppService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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
        $seatIds = $request->input('seat_ids') ?? $stored['ids'] ?? [];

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

        if (! empty($invalidLocks)) {
            return redirect()->route('booking.seats', $showtimeId)
                ->with('error', 'Kunci kursi tidak valid atau sudah kadaluarsa: '.implode(', ', $invalidLocks));
        }

        $subtotal = $seats->count() * $showtime->price;
        $discount = Auth::user()->role === 'customer' ? round($subtotal * 0.1) : 0;
        $total = $subtotal - $discount;

        return view('booking.checkout', [
            'showtime' => $showtime,
            'seats' => $seats,
            'snacks' => Snack::where('is_active', true)->orderBy('price')->get(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ]);
    }

    public function process(Request $request, int $showtimeId, MidtransService $midtrans): JsonResponse
    {
        Booking::expireStalePending();

        $request->validate([
            'seat_ids' => 'required|array|min:1|max:8',
            'seat_ids.*' => 'integer|exists:seats,id',
            'snack_items' => 'sometimes|array',
            'snack_items.*.snack_id' => 'required_with:snack_items|integer|exists:snacks,id',
            'snack_items.*.qty' => 'required_with:snack_items|integer|min:1|max:20',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $showtime = Showtime::with(['movie', 'studio'])->find($showtimeId);

        if (! $showtime) {
            return response()->json(['success' => false, 'message' => 'Jadwal tidak ditemukan.'], 404);
        }

        $seats = Seat::whereIn('id', $request->seat_ids)->get();

        if ($seats->count() !== count($request->seat_ids)) {
            return response()->json(['success' => false, 'message' => 'Beberapa kursi tidak valid.'], 422);
        }

        $occupiedSeatIds = Booking::activeForShowtime($showtimeId)
            ->with('bookingSeats')
            ->get()
            ->flatMap(fn (Booking $b) => $b->bookingSeats->pluck('seat_id'));

        foreach ($seats as $seat) {
            $key = "lock:showtime:{$showtimeId}:seat:{$seat->id}";
            $owner = Redis::get($key);

            if ($occupiedSeatIds->contains($seat->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kursi '.$seat->label.' sudah dibooking atau terjual.',
                ], 422);
            }

            if ($owner !== (string) Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kunci kursi '.$seat->label.' tidak valid atau sudah kadaluarsa.',
                ], 422);
            }
        }

        $bookingCode = 'EC-'.Str::upper(Str::random(8));
        $subtotal = $seats->count() * $showtime->price;
        $discount = Auth::user()->role === 'customer' ? round($subtotal * 0.1) : 0;

        $snackIds = collect($request->input('snack_items', []))->pluck('snack_id');
        $snacks = Snack::whereIn('id', $snackIds)->where('is_active', true)->get()->keyBy('id');

        $snackTotal = 0;
        foreach ($request->input('snack_items', []) as $item) {
            $snack = $snacks->get($item['snack_id']);
            if (! $snack) {
                return response()->json(['success' => false, 'message' => 'Menu makanan tidak valid.'], 422);
            }
            $snackTotal += $snack->price * (int) $item['qty'];
        }

        $total = $subtotal - $discount + $snackTotal;

        try {
            DB::beginTransaction();

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => Auth::id(),
                'showtime_id' => $showtimeId,
                'status' => Booking::STATUS_PENDING,
                'total_amount' => $total,
                'discount_amount' => $discount,
                'snack_total' => $snackTotal,
                'food_pickup_code' => $snackTotal > 0 ? Booking::generateFoodPickupCode() : null,
                'customer_name' => $request->name,
                'customer_email' => $request->email,
                'customer_phone' => $request->phone,
            ]);

            foreach ($seats as $seat) {
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'seat_id' => $seat->id,
                    'seat_label' => $seat->label,
                    'price_at_purchase' => $showtime->price,
                ]);

                $key = "lock:showtime:{$showtimeId}:seat:{$seat->id}";
                Redis::del($key);
            }

            foreach ($request->input('snack_items', []) as $item) {
                $snack = $snacks->get($item['snack_id']);
                BookingSnack::create([
                    'booking_id' => $booking->id,
                    'snack_id' => $snack->id,
                    'snack_name' => $snack->name,
                    'price_at_purchase' => $snack->price,
                    'quantity' => (int) $item['qty'],
                ]);
            }

            DB::commit();

            $booking->load(['showtime.movie', 'showtime.studio', 'user', 'bookingSeats.seat', 'bookingSnacks']);
            $snapToken = $midtrans->createSnapToken($booking);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat, silakan lakukan pembayaran',
                'data' => [
                    'booking_code' => $booking->booking_code,
                    'snap_token' => $snapToken,
                    'total_amount' => $total,
                    'midtrans_configured' => $midtrans->isConfigured(),
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Checkout gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal memproses pemesanan.'], 500);
        }
    }

    public function success(string $code): View
    {
        $booking = Booking::with(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks'])->where('booking_code', $code)->firstOrFail();

        return view('booking.success', ['booking' => $booking]);
    }

    public function pending(string $code): View
    {
        Booking::expireStalePending();

        $booking = Booking::with(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks'])
            ->where('booking_code', $code)
            ->firstOrFail();

        if ($booking->isPaid()) {
            return redirect()->route('booking.success', $booking->booking_code);
        }

        if ($booking->isExpired()) {
            return redirect()->route('my-tickets')
                ->with('status', 'Pemesanan '.$booking->booking_code.' kedaluwarsa karena pembayaran tidak diselesaikan dalam 15 menit.');
        }

        return view('booking.pending', ['booking' => $booking]);
    }

    /**
     * Ambil Snap token baru untuk melanjutkan pembayaran booking pending
     * (dipanggil dari halaman pending).
     */
    public function payToken(string $code, MidtransService $midtrans): JsonResponse
    {
        Booking::expireStalePending();

        $booking = Booking::where('booking_code', $code)->firstOrFail();

        if ($booking->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($booking->isPaid()) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah lunas.',
                'redirect' => route('booking.success', $booking->booking_code),
            ], 422);
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => $booking->isExpired()
                    ? 'Pesanan sudah kedaluwarsa. Silakan pesan ulang dari awal.'
                    : 'Status pesanan tidak valid.',
            ], 422);
        }

        $snapToken = $midtrans->createSnapToken($booking);

        return response()->json([
            'success' => true,
            'data' => [
                'snap_token' => $snapToken,
                'midtrans_configured' => $midtrans->isConfigured(),
            ],
        ]);
    }

    public function myTickets(): View
    {
        Booking::expireStalePending();

        $bookings = Booking::with(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks'])
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        return view('tickets.index', ['bookings' => $bookings]);
    }

    /**
     * Konfirmasi pembayaran (dipanggil dari frontend setelah Snap sukses,
     * atau dari mode demo). Aman dipanggil berulang (idempotent).
     */
    public function confirm(string $code): JsonResponse
    {
        Booking::expireStalePending();

        $booking = Booking::where('booking_code', $code)->firstOrFail();

        if ($booking->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($booking->isPaid()) {
            return response()->json(['success' => true, 'message' => 'Pembayaran sudah dikonfirmasi.']);
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json(['success' => false, 'message' => $booking->isExpired()
                ? 'Pesanan sudah kedaluwarsa. Silakan pilih kursi kembali.'
                : 'Status pesanan tidak valid.'], 422);
        }

        $this->markAsPaid($booking);

        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil dikonfirmasi.']);
    }

    /**
     * Notifikasi HTTP dari Midtrans (webhook). Verifikasi signature otomatis
     * dilakukan oleh Midtrans\\Notification.
     */
    public function notification(Request $request): JsonResponse
    {
        try {
            $notif = new \Midtrans\Notification();
        } catch (\Throwable $e) {
            Log::warning('Midtrans notification signature invalid: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $booking = Booking::where('booking_code', $notif->order_id)->first();

        if (! $booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $status = $notif->transaction_status;

        if (in_array($status, ['settlement', 'capture'], true)) {
            $this->markAsPaid($booking);
        } elseif ($status === 'expire') {
            $booking->update(['status' => Booking::STATUS_EXPIRED]);
        } elseif (in_array($status, ['cancel', 'deny', 'failure'], true)) {
            $booking->update(['status' => Booking::STATUS_CANCELLED]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Unduh tiket PDF (hanya setelah pembayaran lunas).
     */
    public function ticket(string $code): Response
    {
        $booking = Booking::with(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks'])
            ->where('booking_code', $code)
            ->firstOrFail();

        abort_unless($booking->isPaid(), 403, 'Tiket hanya tersedia setelah pembayaran lunas.');

        $isOwner = $booking->user_id === Auth::id();
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        abort_unless($isOwner || $isAdmin, 403);

        $pdf = $this->generateTicketPdf($booking);

        return $pdf->download('tiket-'.$booking->booking_code.'.pdf');
    }

    private function markAsPaid(Booking $booking): void
    {
        if ($booking->isPaid()) {
            return;
        }

        $booking->update([
            'status' => Booking::STATUS_PAID,
            'paid_at' => now(),
            'food_status' => $booking->hasSnacks() ? Booking::FOOD_WAITING : $booking->food_status,
        ]);

        $this->sendTicketEmail($booking);
        $this->sendTicketWhatsApp($booking);
    }

    private function sendTicketEmail(Booking $booking): void
    {
        try {
            $booking->loadMissing(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks']);
            Mail::to($booking->customer_email ?: $booking->user->email)
                ->send(new BookingTicketMail($booking));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email tiket '.$booking->booking_code.': '.$e->getMessage());
        }
    }

    private function sendTicketWhatsApp(Booking $booking): void
    {
        try {
            app(WhatsAppService::class)->sendTicket($booking);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim WhatsApp tiket '.$booking->booking_code.': '.$e->getMessage());
        }
    }

    private function generateTicketPdf(Booking $booking)
    {
        $booking->loadMissing(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks']);

        $pdf = Pdf::loadView('booking.ticket', ['booking' => $booking]);
        $pdf->setPaper('a5', 'landscape');

        return $pdf;
    }
}
