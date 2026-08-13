<?php

namespace App\Http\Controllers;

use App\Services\MovieCatalogService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(MovieCatalogService $catalog): View
    {
        return view('home', [
            'nowShowing' => $catalog->nowShowing(),
            'upcoming' => $catalog->upcoming(),
        ]);
    }
}
