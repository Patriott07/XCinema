<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\View\View;

class MovieController extends Controller
{
    /**
     * Halaman detail film + daftar jadwal tayang.
     */
    public function show(string $slug): View
    {
        $movie = Movie::with(['showtimes' => function ($q) {
            $q->with('studio')->where('show_date', '>=', now()->toDateString())->orderBy('show_date')->orderBy('start_time');
        }])->where('slug', $slug)->first();

        if (! $movie) {
            throw new ModelNotFoundException('Film tidak ditemukan.');
        }

        return view('movies.show', compact('movie'));
    }
}
