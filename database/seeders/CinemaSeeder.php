<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CinemaSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@ecinema.test'],
            [
                'name' => 'Admin Bioskop',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '08120000001',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@ecinema.test'],
            [
                'name' => 'Customer Demo',
                'password' => 'password',
                'role' => 'customer',
                'phone' => '08120000002',
            ]
        );

        $studios = collect([
            ['name' => 'Studio 1', 'total_rows' => 5, 'total_columns' => 8],
            ['name' => 'Studio 2', 'total_rows' => 6, 'total_columns' => 8],
            ['name' => 'Studio 3', 'total_rows' => 4, 'total_columns' => 6],
        ])->map(function ($data) {
            $studio = Studio::firstOrCreate(
                ['name' => $data['name']],
                [
                    'capacity' => $data['total_rows'] * $data['total_columns'],
                    'total_rows' => $data['total_rows'],
                    'total_columns' => $data['total_columns'],
                ]
            );

            $this->seedSeats($studio->id, $data['total_rows'], $data['total_columns']);

            return $studio;
        });

        $movies = collect([
            ['title' => 'Silent Horizon', 'duration' => 132, 'rating' => '13+', 'status' => 'now_showing'],
            ['title' => 'The Last Outpost', 'duration' => 118, 'rating' => 'SU', 'status' => 'now_showing'],
            ['title' => 'Neon District', 'duration' => 105, 'rating' => '17+', 'status' => 'now_showing'],
            ['title' => 'Project Dune', 'duration' => 145, 'rating' => '13+', 'status' => 'upcoming'],
        ])->map(function ($data) {
            return Movie::firstOrCreate(
                ['slug' => Str::slug($data['title'])],
                [
                    'title' => $data['title'],
                    'synopsis' => "Sinopsis singkat untuk film {$data['title']}.",
                    'poster_url' => null,
                    'duration_minutes' => $data['duration'],
                    'rating' => $data['rating'],
                    'status' => $data['status'],
                    'release_date' => now()->toDateString(),
                ]
            );
        });

        $priceBase = 40000;
        foreach ($movies as $movie) {
            $showDays = $movie->status === 'now_showing' ? [0, 1] : [3];
            foreach ($showDays as $offset) {
                $studio = $studios->random();
                $start = Carbon::today()->addDays($offset)->setTime(19, 0);

                Showtime::firstOrCreate(
                    [
                        'movie_id' => $movie->id,
                        'studio_id' => $studio->id,
                        'show_date' => $start->toDateString(),
                        'start_time' => '19:00',
                    ],
                    [
                        'end_time' => $start->addMinutes($movie->duration_minutes)->format('H:i'),
                        'price' => $priceBase + ($studios->search($studio) * 5000),
                    ]
                );
            }
        }
    }

    private function seedSeats(int $studioId, int $rows, int $columns): void
    {
        for ($row = 1; $row <= $rows; $row++) {
            for ($col = 1; $col <= $columns; $col++) {
                $label = chr(64 + $row).$col; // A1, A2, ...
                Seat::firstOrCreate(
                    ['studio_id' => $studioId, 'row_number' => $row, 'seat_number' => $col],
                    ['label' => $label]
                );
            }
        }
    }
}
