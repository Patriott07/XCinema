<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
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
            ['name' => 'Studio 1', 'total_rows' => 11, 'total_columns' => 15, 'custom_seats' => true],
            ['name' => 'Studio 2', 'total_rows' => 6, 'total_columns' => 8, 'custom_seats' => false],
            ['name' => 'Studio 3', 'total_rows' => 4, 'total_columns' => 6, 'custom_seats' => false],
        ])->map(function ($data) {
            $studio = Studio::firstOrCreate(
                ['name' => $data['name']],
                [
                    'capacity' => $data['total_rows'] * $data['total_columns'],
                    'total_rows' => $data['total_rows'],
                    'total_columns' => $data['total_columns'],
                ]
            );

            if ($data['custom_seats']) {
                Seat::where('studio_id', $studio->id)->delete();
                $this->seedCustomSeats($studio->id, $data['total_rows'], $data['total_columns']);
            } else {
                $this->seedSeats($studio->id, $data['total_rows'], $data['total_columns']);
            }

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

        $snacks = [
            ['name' => 'Popcorn Reguler', 'description' => 'Popcorn buttery 32oz', 'price' => 25000, 'emoji' => '🍿', 'image_url' => 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?w=400&q=80'],
            ['name' => 'Popcorn Jumbo', 'description' => 'Popcorn buttery 64oz, cukup untuk berbagi', 'price' => 45000, 'emoji' => '🍿', 'image_url' => 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?w=400&q=80'],
            ['name' => 'Soda Reguler', 'description' => 'Soda dingin dengan es', 'price' => 20000, 'emoji' => '🥤', 'image_url' => 'https://images.unsplash.com/photo-1554866585-cd94860890b7?w=400&q=80'],
            ['name' => 'Air Mineral', 'description' => 'Air mineral kemasan 600ml', 'price' => 12000, 'emoji' => '💧', 'image_url' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=400&q=80'],
            ['name' => 'Es Teh Manis', 'description' => 'Teh manis dingin', 'price' => 18000, 'emoji' => '🍵', 'image_url' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&q=80'],
            ['name' => 'Combo Popcorn + Soda', 'description' => 'Popcorn reguler + soda reguler (hemat Rp5.000)', 'price' => 40000, 'emoji' => '🍿🥤', 'image_url' => 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?w=400&q=80'],
            ['name' => 'Cokelat Bar', 'description' => 'Cokelat batang premium', 'price' => 15000, 'emoji' => '🍫', 'image_url' => 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?w=400&q=80'],
            ['name' => 'Kentang Goreng', 'description' => 'Kentang goreng crispy dengan saus', 'price' => 30000, 'emoji' => '🍟', 'image_url' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400&q=80'],
        ];

        foreach ($snacks as $snack) {
            Snack::updateOrCreate(
                ['name' => $snack['name']],
                [
                    'emoji' => $snack['emoji'],
                    'description' => $snack['description'],
                    'price' => $snack['price'],
                    'image_url' => $snack['image_url'],
                    'is_active' => true,
                ]
            );
        }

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

    /**
     * Layout khusus Studio 1:
     * Row A-B (1-2): seat 1-15
     * Row C-K (3-11): seat 3-15 (seat 1-2 tidak ada / gang tengah)
     */
    private function seedCustomSeats(int $studioId, int $rows, int $columns): void
    {
        for ($row = 1; $row <= $rows; $row++) {
            $rowLabel = chr(64 + $row);
            
            if ($row <= 2) {
                // Row A-B: seats 1-15
                for ($col = 1; $col <= $columns; $col++) {
                    $label = $rowLabel.$col;
                    Seat::firstOrCreate(
                        ['studio_id' => $studioId, 'row_number' => $row, 'seat_number' => $col],
                        ['label' => $label]
                    );
                }
            } else {
                // Row C-K: seats 3-15 (gang di kolom 1-2)
                for ($col = 3; $col <= $columns; $col++) {
                    $label = $rowLabel.$col;
                    Seat::firstOrCreate(
                        ['studio_id' => $studioId, 'row_number' => $row, 'seat_number' => $col],
                        ['label' => $label]
                    );
                }
            }
        }
    }
}
