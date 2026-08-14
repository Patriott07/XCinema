<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Showtime;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MovieController extends Controller
{
    /**
     * Halaman detail film + daftar jadwal tayang (dengan filter 7 hari).
     */
    public function show(string $slug): View
    {
        $movie = Movie::with('galleries')->where('slug', $slug)->first();

        if (! $movie) {
            throw new ModelNotFoundException('Film tidak ditemukan.');
        }

        $start = now()->startOfDay();
        $end = $start->copy()->addDays(6)->endOfDay();

        $allShowtimes = $movie->showtimes()
            ->with('studio')
            ->whereBetween('show_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('show_date')
            ->orderBy('start_time')
            ->get();

        // 7 hari ke depan: tanggal + nama hari + jumlah jadwal tiap hari.
        $week = $this->buildWeek($start->copy(), $allShowtimes);

        return view('movies.show', [
            'movie' => $movie,
            'week' => $week,
            'showtimes' => $allShowtimes,
        ]);
    }

    /**
     * Susun daftar 7 hari dengan info nama hari, format tanggal, dan jumlah jadwal.
     *
     * @param  Collection<int, Showtime>  $showtimes
     * @return Collection<int, array{date:string,day:string,date_label:string,count:int,active:bool}>
     */
    private function buildWeek(Carbon $start, $showtimes)
    {
        $byDate = $showtimes->groupBy(fn ($s) => $s->show_date->toDateString());

        return collect(range(0, 6))->map(function ($i) use ($start, $byDate) {
            $date = $start->copy()->addDays($i)->locale('id');
            $iso = $date->toDateString();

            return [
                'date' => $iso,
                'day' => $date->isoFormat('ddd'),          // Rab, Kam, Jum
                'date_label' => $date->translatedFormat('d M'), // 13 Agu
                'count' => optional($byDate->get($iso))->count() ?? 0,
                'active' => $iso === now()->toDateString(),
            ];
        });
    }
}
