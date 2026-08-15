<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Movie;
use App\Models\MovieGallery;
use App\Services\MovieCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.movies.index', [
            'movies' => $this->moviesQuery($request),
        ]);
    }

    public function create(): View
    {
        return view('admin.movies.form', ['movie' => null]);
    }

    public function store(Request $request, MovieCatalogService $catalog): RedirectResponse
    {
        $data = $this->validated($request);

        $movie = Movie::create($data + ['slug' => $this->uniqueSlug($data['title'])]);

        $this->handlePoster($request, $movie);
        $this->handleTrailer($request, $movie);
        $this->handleGallery($request, $movie);

        $catalog->flush();

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil ditambahkan.');
    }

    public function edit(Movie $movie): View
    {
        return view('admin.movies.form', ['movie' => $movie->load('galleries')]);
    }

    public function update(Request $request, Movie $movie, MovieCatalogService $catalog): RedirectResponse
    {
        $data = $this->validated($request);

        $slug = Str::slug($data['title']);
        if ($slug !== $movie->slug && Movie::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $movie->update($data + ['slug' => $slug]);

        $this->handlePoster($request, $movie);
        $this->handleTrailer($request, $movie);
        $this->handleGallery($request, $movie, true);

        $catalog->flush();

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil diperbarui.');
    }

    public function destroy(Movie $movie, MovieCatalogService $catalog): RedirectResponse
    {
        if ($movie->showtimes()->exists()) {
            return redirect()->route('admin.movies.index')
                ->with('status', 'Film tidak bisa dihapus karena sudah memiliki jadwal tayang.');
        }

        $movie->delete();

        $catalog->flush();

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil dihapus.');
    }

    private function moviesQuery(?Request $request = null)
    {
        return Movie::withCount('showtimes')
            ->with([
                'upcomingShowtimes' => fn ($q) => $q
                    ->with('studio')
                    ->withCount(['seatsSold as seats_sold' => fn ($b) => $b->whereHas('booking', fn ($bk) => $bk->where('status', Booking::STATUS_PAID))]),
            ])
            ->when($request && $request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$request->input('search').'%'))
            ->orderByDesc('release_date')
            ->get();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'poster' => ['nullable', 'image', 'max:2048'],
            'poster_url' => ['nullable', 'url', 'max:1000'],
            'trailer_url' => ['nullable', 'url', 'max:1000'],
            'trailer_file' => ['nullable', 'file', 'mimes:mp4,webm,ogg,mov', 'max:20480'],
            'remove_trailer' => ['nullable', 'boolean'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:999'],
            'projection_type' => ['nullable', 'in:2D,3D,IMAX'],
            'base_price' => ['nullable', 'integer', 'min:1000', 'max:5000000'],
            'rating' => ['required', 'string', 'max:10'],
            'status' => ['required', 'in:now_showing,upcoming'],
            'release_date' => ['required', 'date'],
            'gallery_images' => ['nullable', 'array', 'max:10'],
            'gallery_images.*' => ['image', 'max:2048'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['integer'],
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        if (Movie::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        return $slug;
    }

    /**
     * Simpan file trailer yang di-upload, atau hapus bila diminta.
     */
    private function handleTrailer(Request $request, Movie $movie): void
    {
        if ($request->hasFile('trailer_file')) {
            if ($movie->trailer_file) {
                \Storage::disk('public')->delete($movie->trailer_file);
            }

            $path = $request->file('trailer_file')->store('movie-trailers', 'public');
            $movie->update(['trailer_file' => $path, 'trailer_url' => null]);
        } elseif ($request->boolean('remove_trailer')) {
            if ($movie->trailer_file) {
                \Storage::disk('public')->delete($movie->trailer_file);
            }
            $movie->update(['trailer_file' => null]);
        }
    }

    /**
     * Simpan file poster ke storage, atau gunakan poster_url bila tidak ada upload.
     */
    private function handlePoster(Request $request, Movie $movie): void
    {
        if ($request->hasFile('poster')) {
            $path = $request->file('poster')->store('movie-posters', 'public');

            if ($movie->poster_url && str_starts_with($movie->poster_url, '/storage/movie-posters/')) {
                \Storage::disk('public')->delete(str_replace('/storage/', '', $movie->poster_url));
            }

            $movie->update(['poster_url' => '/storage/'.$path]);
        } elseif ($request->filled('poster_url')) {
            $movie->update(['poster_url' => $request->input('poster_url')]);
        }
    }

    /**
     * Tambah foto galeri baru dan hapus galeri yang ditandai dihapus.
     */
    private function handleGallery(Request $request, Movie $movie, bool $allowRemove = false): void
    {
        $sort = $movie->galleries()->max('sort_order') ?? 0;

        foreach ($request->file('gallery_images', []) as $file) {
            $path = $file->store('movie-galleries', 'public');

            MovieGallery::create([
                'movie_id' => $movie->id,
                'image_url' => '/storage/'.$path,
                'sort_order' => ++$sort,
            ]);
        }

        if ($allowRemove && $request->filled('remove_gallery')) {
            $movie->galleries()
                ->whereIn('id', $request->input('remove_gallery'))
                ->get()
                ->each(function (MovieGallery $gallery) {
                    if (str_starts_with($gallery->image_url, '/storage/movie-galleries/')) {
                        \Storage::disk('public')->delete(str_replace('/storage/', '', $gallery->image_url));
                    }
                    $gallery->delete();
                });
        }
    }
}