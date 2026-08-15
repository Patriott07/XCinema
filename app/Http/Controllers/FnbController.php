<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FnbController extends Controller
{
    public function dashboard(): View
    {
        $stats = $this->stats();

        return view('fnb.dashboard', [
            'stats' => $stats,
            'orders' => $this->ordersQuery('waiting', '')->get()->map(fn ($b) => $this->orderPayload($b))->values(),
        ]);
    }

    /**
     * Daftar pesanan F&B untuk dashboard loket (live search + filter status).
     */
    public function orders(Request $request): JsonResponse
    {
        $status = in_array($request->input('status'), ['waiting', 'completed', 'all'], true)
            ? $request->input('status')
            : 'all';

        $search = trim((string) $request->input('search', ''));

        $orders = $this->ordersQuery($status, $search)->get()
            ->map(fn ($b) => $this->orderPayload($b))
            ->values();

        return response()->json([
            'orders' => $orders,
            'stats' => $this->stats(),
        ]);
    }

    /**
     * Tandai pesanan sudah diambil pelanggan.
     */
    public function complete(Booking $booking): JsonResponse
    {
        abort_unless($booking->hasSnacks(), 404, 'Pesanan tidak memiliki makanan.');

        if (! $booking->isFoodCompleted()) {
            $booking->update(['food_status' => Booking::FOOD_COMPLETED]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan '.$booking->food_pickup_code.' selesai.',
            'stats' => $this->stats(),
        ]);
    }

    private function ordersQuery(string $status, string $search)
    {
        $query = Booking::with(['bookingSnacks', 'showtime.movie'])
            ->where('status', Booking::STATUS_PAID)
            ->whereNotNull('food_pickup_code');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('food_pickup_code', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%');
            });
        }

        if ($status === 'waiting') {
            $query->where(function ($q) {
                $q->where('food_status', Booking::FOOD_WAITING)
                    ->orWhereNull('food_status');
            });
        } elseif ($status === 'completed') {
            $query->where('food_status', Booking::FOOD_COMPLETED);
        }

        return $query->orderByDesc('paid_at');
    }

    private function orderPayload(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'code' => $booking->food_pickup_code,
            'booking_code' => $booking->booking_code,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'movie_title' => $booking->showtime?->movie?->title,
            'snack_total' => (int) $booking->snack_total,
            'total_amount' => (int) $booking->total_amount,
            'status' => $booking->isFoodCompleted() ? 'completed' : 'waiting',
            'paid_at' => $booking->paid_at?->diffForHumans(),
            'items' => $booking->bookingSnacks->map(fn ($s) => [
                'name' => $s->snack_name,
                'qty' => $s->quantity,
                'price' => (int) $s->price_at_purchase,
            ])->values(),
        ];
    }

    private function stats(): array
    {
        $base = Booking::where('status', Booking::STATUS_PAID)->whereNotNull('food_pickup_code');

        $waiting = (clone $base)->where(function ($q) {
            $q->where('food_status', Booking::FOOD_WAITING)->orWhereNull('food_status');
        })->count();

        $completed = (clone $base)->where('food_status', Booking::FOOD_COMPLETED)->count();

        return [
            'waiting' => $waiting,
            'completed' => $completed,
            'total' => $waiting + $completed,
        ];
    }
}