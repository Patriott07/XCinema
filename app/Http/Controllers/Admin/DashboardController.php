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

        $analytics = [
            'avg_occupancy' => $avgOccupancy,
            'revenue_today' => $revenueToday,
            'active_movies' => $activeMovies,
            'pending_count' => $pendingCount,
            'pending_amount' => $pendingAmount,
            'unsold_prime_seats' => $this->unsoldPrimeSeats(),
            'weekend_projection' => $this->weekendProjection(),
        ];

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
            'recentBookings',
            'analytics'
        ));
    }

    /**
     * Kursi prime (baris tengah, kolom tengah) yang belum terisi pada jadwal mendatang.
     */
    private function unsoldPrimeSeats(): int
    {
        $upcoming = Showtime::with(['studio.seats', 'seatsSold'])
            ->where('show_date', '>=', today()->toDateString())
            ->get();

        $sold = collect();
        foreach ($upcoming as $showtime) {
            foreach ($showtime->seatsSold as $bookingSeat) {
                $sold->push($bookingSeat->seat_id);
            }
        }

        $prime = 0;
        foreach ($upcoming as $showtime) {
            if (! $showtime->studio) {
                continue;
            }
            $rows = $showtime->studio->total_rows;
            $cols = $showtime->studio->total_columns;
            foreach ($showtime->studio->seats as $seat) {
                $isMiddleRow = abs($seat->row_number - ($rows + 1) / 2) < 1.0;
                $isMiddleCol = abs($seat->seat_number - ($cols + 1) / 2) < 1.0;
                if (($isMiddleRow || $isMiddleCol) && ! $sold->contains($seat->id)) {
                    $prime++;
                }
            }
        }

        return $prime;
    }

    /**
     * Estimasi pendapatan akhir pekan berdasarkan rata-rata 7 hari terakhir.
     */
    private function weekendProjection(): int
    {
        $avgDaily = Booking::where('status', Booking::STATUS_PAID)
            ->where('paid_at', '>=', now()->subDays(7))
            ->pluck('total_amount')
            ->avg();

        return (int) round(($avgDaily ?: 0) * 1.35);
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