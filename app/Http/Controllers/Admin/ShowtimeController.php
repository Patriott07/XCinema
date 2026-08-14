<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Showtime;
use App\Models\Studio;
use App\Services\MovieCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShowtimeController extends Controller
{
    public function index(): View
    {
        $showtimes = Showtime::with(['movie', 'studio'])
            ->orderByDesc('show_date')
            ->orderBy('start_time')
            ->get();

        return view('admin.showtimes.index', ['showtimes' => $showtimes]);
    }

    public function create(): View
    {
        return view('admin.showtimes.form', [
            'showtime' => null,
            'movies' => Movie::orderBy('title')->get(),
            'studios' => Studio::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, MovieCatalogService $catalog): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->hasOverlap($data)) {
            return back()->withErrors(['overlap' => 'Studio sudah dijadwalkan pada rentang waktu tersebut di tanggal yang sama.'])->withInput();
        }

        Showtime::create($data);

        $catalog->flush();

        return redirect()->route('admin.showtimes.index')
            ->with('status', 'Jadwal tayang berhasil ditambahkan.');
    }

    public function edit(Showtime $showtime): View
    {
        return view('admin.showtimes.form', [
            'showtime' => $showtime,
            'movies' => Movie::orderBy('title')->get(),
            'studios' => Studio::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Showtime $showtime, MovieCatalogService $catalog): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->hasOverlap($data, $showtime)) {
            return back()->withErrors(['overlap' => 'Studio sudah dijadwalkan pada rentang waktu tersebut di tanggal yang sama.'])->withInput();
        }

        $showtime->update($data);

        $catalog->flush();

        return redirect()->route('admin.showtimes.index')
            ->with('status', 'Jadwal tayang berhasil diperbarui.');
    }

    public function destroy(Showtime $showtime, MovieCatalogService $catalog): RedirectResponse
    {
        if ($showtime->bookings()->exists()) {
            return redirect()->route('admin.showtimes.index')
                ->with('status', 'Jadwal tidak bisa dihapus karena sudah memiliki pemesanan.');
        }

        $showtime->delete();

        $catalog->flush();

        return redirect()->route('admin.showtimes.index')
            ->with('status', 'Jadwal tayang berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'movie_id' => ['required', 'exists:movies,id'],
            'studio_id' => ['required', 'exists:studios,id'],
            'show_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'price' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
    }

    private function hasOverlap(array $data, ?Showtime $ignore = null): bool
    {
        return Showtime::where('studio_id', $data['studio_id'])
            ->whereDate('show_date', $data['show_date'])
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))
            ->where(function ($q) use ($data) {
                $q->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            })
            ->exists();
    }
}
