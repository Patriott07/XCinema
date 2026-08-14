<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Snack;
use App\Models\Studio;
use App\Services\MovieCatalogService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(MovieCatalogService $catalog): View
    {
        return view('home', [
            'nowShowing' => $catalog->nowShowing(),
            'upcoming' => $catalog->upcoming(),
            'snacks' => Snack::where('is_active', true)->orderBy('price')->take(4)->get(),
            'stats' => [
                'movies' => Movie::count(),
                'studios' => Studio::count(),
                'seats' => Seat::count(),
                'bookings' => Booking::count(),
            ],
        ]);
    }
}
