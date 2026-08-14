<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use App\Services\MovieCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MovieShowtimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $studio = Studio::create(['name' => 'Studio 1', 'capacity' => 6, 'total_rows' => 1, 'total_columns' => 6]);
        foreach (range(1, 6) as $col) {
            Seat::create(['studio_id' => $studio->id, 'row_number' => 1, 'seat_number' => $col, 'label' => "A{$col}"]);
        }

        Movie::create([
            'title' => 'Silent Horizon',
            'slug' => 'silent-horizon',
            'synopsis' => 'Sinopsis film',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);

        Movie::create([
            'title' => 'Project Dune',
            'slug' => 'project-dune',
            'synopsis' => 'Sinopsis film',
            'duration_minutes' => 150,
            'rating' => '13+',
            'status' => 'upcoming',
            'release_date' => now()->addWeek(),
        ]);
    }

    private function makeShowtime(): Showtime
    {
        return Showtime::create([
            'movie_id' => Movie::where('slug', 'silent-horizon')->first()->id,
            'studio_id' => Studio::first()->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 50000,
        ]);
    }

    public function test_homepage_shows_now_showing_and_upcoming(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Silent Horizon')
            ->assertSee('Project Dune')
            ->assertSee('Now Showing')
            ->assertSee('Upcoming');
    }

    public function test_movie_detail_page_shows_trailer_and_gallery(): void
    {
        $movie = Movie::where('slug', 'silent-horizon')->first();
        $movie->update([
            'trailer_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $movie->galleries()->create(['image_url' => '/storage/movie-galleries/g1.jpg', 'sort_order' => 1]);
        $movie->galleries()->create(['image_url' => '/storage/movie-galleries/g2.jpg', 'sort_order' => 2]);

        $this->get(route('movies.show', $movie->slug))
            ->assertOk()
            ->assertSee('youtube.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('Trailer', false)
            ->assertSee('Galeri Foto', false)
            ->assertSee('/storage/movie-galleries/g1.jpg', false);
    }

    public function test_movie_detail_page_hides_trailer_when_empty(): void
    {
        $this->get(route('movies.show', 'silent-horizon'))
            ->assertOk()
            ->assertDontSee('youtube.com/embed/');
    }

    public function test_admin_movie_create_flushes_catalog_cache(): void
    {
        Cache::forget(MovieCatalogService::NOW_SHOWING_KEY);
        Cache::forget(MovieCatalogService::UPCOMING_KEY);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.movies.store'), [
            'title' => 'Neon District',
            'synopsis' => 'Sinopsis',
            'duration_minutes' => 105,
            'rating' => '17+',
            'status' => 'upcoming',
            'release_date' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('admin.movies.index'));

        $this->assertFalse(Cache::has(MovieCatalogService::NOW_SHOWING_KEY));
        $this->assertFalse(Cache::has(MovieCatalogService::UPCOMING_KEY));
    }

    public function test_homepage_uses_redis_cache(): void
    {
        $this->get(route('home'))->assertOk();

        $this->assertTrue(Cache::has(MovieCatalogService::NOW_SHOWING_KEY));
    }

    public function test_movie_detail_page_shows_showtimes(): void
    {
        $showtime = $this->makeShowtime();

        $this->get(route('movies.show', 'silent-horizon'))
            ->assertOk()
            ->assertSee('Silent Horizon')
            ->assertSee('Pilih Jadwal Tayang');
    }

    public function test_movie_detail_page_has_seven_day_filter(): void
    {
        $this->makeShowtime();

        $this->get(route('movies.show', 'silent-horizon'))
            ->assertOk()
            ->assertSee('dayFilter');
    }

    public function test_movie_not_found_returns_404(): void
    {
        $this->get(route('movies.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_seats_page_shows_seat_grid(): void
    {
        $showtime = $this->makeShowtime();

        $this->get(route('showtimes.seats', $showtime))
            ->assertOk()
            ->assertSee('Pilih Kursi')
            ->assertSee('A1')
            ->assertSee('A6');
    }

    public function test_paid_seat_is_marked_sold(): void
    {
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        $user = User::factory()->create();
        $booking = Booking::create([
            'booking_code' => 'TIX-TEST-001',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'total_amount' => 50000,
            'status' => Booking::STATUS_PAID,
        ]);
        BookingSeat::create([
            'booking_id' => $booking->id,
            'seat_id' => $seat->id,
            'seat_label' => $seat->label,
            'price_at_purchase' => 50000,
            'status' => 'sold',
        ]);

        $this->get(route('showtimes.seats', $showtime))
            ->assertOk()
            ->assertSee('Terisi');
    }

    public function test_locked_seat_is_marked_locked(): void
    {
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        Redis::set("lock:showtime:{$showtime->id}:seat:{$seat->id}", 'user:1', 'EX', 600);

        $this->get(route('showtimes.seats', $showtime))
            ->assertOk()
            ->assertSee('Dibooking');

        Redis::del("lock:showtime:{$showtime->id}:seat:{$seat->id}");
    }
}
