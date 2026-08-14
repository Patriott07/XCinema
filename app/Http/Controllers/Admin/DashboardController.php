<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Movie;
use App\Models\Showtime;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        Booking::expireStalePending();

        $paid = Booking::where('status', Booking::STATUS_PAID);

        // Kartu 1: Total Revenue (lunas hari ini) + jumlah tiket lunas hari ini.
        $revenueToday = (clone $paid)->whereDate('paid_at', today())->sum('total_amount');
        $ticketsPaidToday = BookingSeat::whereHas('booking', fn ($q) => $q->where('status', Booking::STATUS_PAID)->whereDate('paid_at', today()))->count();

        // Kartu 2: Pending Orders (nilai + jumlah booking menunggu pembayaran).
        $pendingAmount = Booking::where('status', Booking::STATUS_PENDING)->sum('total_amount');
        $pendingCount = Booking::where('status', Booking::STATUS_PENDING)->count();

        // Kartu 3: Expired / Cancelled (nilai + jumlah tiket hilang).
        $lostAmount = Booking::whereIn('status', [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED])->sum('total_amount');
        $lostCount = Booking::whereIn('status', [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED])->count();

        // Kartu 4: Now Showing (jumlah film aktif + rata-rata okupansi studio).
        $activeMovies = Movie::where('status', 'now_showing')->count();
        $avgOccupancy = $this->averageOccupancy();

        // Cashflow chart: total penjualan per status.
        $cashflowByStatus = [
            ['label' => 'Paid', 'value' => (clone $paid)->sum('total_amount')],
            ['label' => 'Pending', 'value' => Booking::where('status', Booking::STATUS_PENDING)->sum('total_amount')],
            ['label' => 'Expired', 'value' => Booking::where('status', Booking::STATUS_EXPIRED)->sum('total_amount')],
        ];

        // Donut: penjualan per format / jenis proyeksi (2D, 3D, IMAX).
        $salesByFormat = Booking::where('bookings.status', Booking::STATUS_PAID)
            ->join('showtimes', 'bookings.showtime_id', '=', 'showtimes.id')
            ->join('movies', 'showtimes.movie_id', '=', 'movies.id')
            ->selectRaw('COALESCE(movies.projection_type, "2D") as projection_type, SUM(bookings.total_amount) as total')
            ->groupBy('projection_type')
            ->pluck('total', 'projection_type')
            ->map(fn ($total, $format) => ['label' => strtoupper($format), 'value' => (int) $total])
            ->values()
            ->all();

        if (empty($salesByFormat)) {
            $salesByFormat = [['label' => '2D', 'value' => 0]];
        }

        $recentBookings = Booking::with(['user', 'showtime.movie', 'showtime.studio', 'bookingSeats'])
            ->orderByDesc('created_at')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'revenueToday',
            'ticketsPaidToday',
            'pendingAmount',
            'pendingCount',
            'lostAmount',
            'lostCount',
            'activeMovies',
            'avgOccupancy',
            'cashflowByStatus',
            'salesByFormat',
            'recentBookings'
        ));
    }

    /**
     * Rata-rata okupansi kursi terisi dari jadwal yang masih akan tayang.
     */
    private function averageOccupancy(): int
    {
        $upcoming = Showtime::withCount(['bookings as seats_sold' => fn ($q) => $q->where('status', Booking::STATUS_PAID)])
            ->where('show_date', '>=', today()->toDateString())
            ->get();

        if ($upcoming->isEmpty()) {
            return 0;
        }

        $totalSold = $upcoming->sum('seats_sold');
        $totalCapacity = $upcoming->sum(fn (Showtime $s) => $s->studio?->capacity ?? 0);

        if ($totalCapacity === 0) {
            return 0;
        }

        return (int) round($totalSold / $totalCapacity * 100);
    }
}