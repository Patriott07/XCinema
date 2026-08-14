<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminMovieController extends Controller
{
    public function index(): View
    {
        $movies = Movie::withCount('showtimes')
            ->orderByDesc('release_date')
            ->get();

        return view('admin.movies.index', ['movies' => $movies]);
    }

    public function create(): View
    {
        return view('admin.movies.form', ['movie' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Movie::create($data + ['slug' => $this->uniqueSlug($request->title)]);

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil ditambahkan.');
    }

    public function edit(Movie $movie): View
    {
        return view('admin.movies.form', ['movie' => $movie]);
    }

    public function update(Request $request, Movie $movie): RedirectResponse
    {
        $data = $this->validated($request);

        $slug = Str::slug($data['title']);
        if ($slug !== $movie->slug && Movie::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $movie->update($data + ['slug' => $slug]);

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil diperbarui.');
    }

    public function destroy(Movie $movie): RedirectResponse
    {
        if ($movie->showtimes()->exists()) {
            return redirect()->route('admin.movies.index')
                ->with('status', 'Film tidak bisa dihapus karena sudah memiliki jadwal tayang.');
        }

        $movie->delete();

        return redirect()->route('admin.movies.index')
            ->with('status', 'Film berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'poster_url' => ['nullable', 'url', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:999'],
            'rating' => ['required', 'string', 'max:10'],
            'status' => ['required', 'in:now_showing,upcoming'],
            'release_date' => ['required', 'date'],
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
}
