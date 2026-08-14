<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Movie;
use App\Models\Snack;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        Booking::expireStalePending();

        $paidBookings = Booking::where('status', Booking::STATUS_PAID);

        $revenueToday = (clone $paidBookings)->whereDate('paid_at', today())->sum('total_amount');
        $revenueMonth = (clone $paidBookings)->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('total_amount');
        $ticketsSold = BookingSeat::whereHas('booking', fn ($q) => $q->where('status', Booking::STATUS_PAID))->count();
        $pendingCount = Booking::where('status', Booking::STATUS_PENDING)->count();

        $dailyRevenue = collect(range(6, 0))
            ->map(function (int $daysAgo) {
                $day = today()->subDays($daysAgo);

                return [
                    'label' => $day->translatedFormat('D'),
                    'date' => $day->toDateString(),
                    'value' => Booking::where('status', Booking::STATUS_PAID)
                        ->whereDate('paid_at', $day)
                        ->sum('total_amount'),
                ];
            })
            ->values();

        $maxDaily = max($dailyRevenue->max('value'), 1);

        $statusDistribution = collect([
            'paid' => Booking::where('status', Booking::STATUS_PAID)->count(),
            'pending' => Booking::where('status', Booking::STATUS_PENDING)->count(),
            'expired' => Booking::where('status', Booking::STATUS_EXPIRED)->count(),
            'cancelled' => Booking::where('status', Booking::STATUS_CANCELLED)->count(),
        ]);

        $topMovies = Movie::withCount([
            'showtimes as tickets_sold' => fn ($q) => $q->whereHas('bookings', fn ($b) => $b->where('status', Booking::STATUS_PAID)),
        ])
            ->orderByDesc('tickets_sold')
            ->take(5)
            ->get();

        $topSnacks = Snack::withCount([
            'bookingSnacks as qty_sold' => fn ($q) => $q->whereHas('booking', fn ($b) => $b->where('status', Booking::STATUS_PAID)),
        ])
            ->orderByDesc('qty_sold')
            ->take(5)
            ->get();

        $recentBookings = Booking::with(['user', 'showtime.movie', 'showtime.studio'])
            ->orderByDesc('created_at')
            ->take(6)
            ->get();

        $customers = User::where('role', 'customer')->count();

        return view('admin.dashboard', compact(
            'revenueToday',
            'revenueMonth',
            'ticketsSold',
            'pendingCount',
            'dailyRevenue',
            'maxDaily',
            'statusDistribution',
            'topMovies',
            'topSnacks',
            'recentBookings',
            'customers'
        ));
    }
}
