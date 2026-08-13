<?php

namespace App\Services;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class MovieCatalogService
{
    /**
     * Redis cache key untuk daftar film "Now Showing".
     */
    public const NOW_SHOWING_KEY = 'movies:now_showing';

    /**
     * Redis cache key untuk daftar film "Upcoming".
     */
    public const UPCOMING_KEY = 'movies:upcoming';

    /**
     * Masa berlaku cache (detik) = 1 jam.
     */
    private const TTL = 3600;

    /**
     * Ambil daftar film Now Showing. Dibaca langsung dari Redis RAM,
     * sehingga query MySQL tidak tersentuh pada request berikutnya.
     *
     * @return Collection<int, Movie>
     */
    public function nowShowing(): Collection
    {
        $query = fn () => Movie::where('status', 'now_showing')
            ->orderByDesc('release_date')
            ->withCount('showtimes')
            ->get();

        return Cache::remember(self::NOW_SHOWING_KEY, self::TTL, $query);
    }

    /**
     * Ambil daftar film Upcoming.
     *
     * @return Collection<int, Movie>
     */
    public function upcoming(): Collection
    {
        return Cache::remember(self::UPCOMING_KEY, self::TTL, function () {
            return Movie::where('status', 'upcoming')
                ->orderBy('release_date')
                ->get();
        });
    }

    /**
     * Bersihkan cache katalog film. Dipanggil saat admin menambah/mengubah film
     * agar data Now Showing & Upcoming di web langsung ter-update.
     */
    public function flush(): void
    {
        Cache::forget(self::NOW_SHOWING_KEY);
        Cache::forget(self::UPCOMING_KEY);
    }
}
