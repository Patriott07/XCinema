<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class SeatLockTest extends TestCase
{
    use RefreshDatabase;

    private Studio $studio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studio = Studio::create(['name' => 'Studio 1', 'capacity' => 6, 'total_rows' => 1, 'total_columns' => 6]);
        foreach (range(1, 6) as $col) {
            Seat::create(['studio_id' => $this->studio->id, 'row_number' => 1, 'seat_number' => $col, 'label' => "A{$col}"]);
        }
    }

    private function makeShowtime(): Showtime
    {
        $movie = Movie::create([
            'title' => 'Silent Horizon',
            'slug' => 'silent-horizon',
            'synopsis' => 'Sinopsis film',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);

        return Showtime::create([
            'movie_id' => $movie->id,
            'studio_id' => $this->studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 40000,
        ]);
    }

    public function test_guest_cannot_lock_seat(): void
    {
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        $this->postJson(route('api.showtimes.lock', $showtime), ['seat_ids' => [$seat->id]])
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_lock_and_release_seat(): void
    {
        $showtime = $this->makeShowtime();
        $seat = Seat::first();
        $user = User::factory()->create();

        $key = "lock:showtime:{$showtime->id}:seat:{$seat->id}";
        Redis::del($key);

        $this->actingAs($user)
            ->postJson(route('api.showtimes.lock', $showtime), ['seat_ids' => [$seat->id]])
            ->assertOk()
            ->assertJsonPath('locked.0', $seat->id);

        $this->assertSame((string) $user->id, Redis::get($key));

        $this->actingAs($user)
            ->postJson(route('api.showtimes.release', $showtime), ['seat_ids' => [$seat->id]])
            ->assertOk();

        $this->assertNull(Redis::get($key));
    }

    public function test_locked_seat_cannot_be_locked_by_another_user(): void
    {
        $showtime = $this->makeShowtime();
        $seat = Seat::first();
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $key = "lock:showtime:{$showtime->id}:seat:{$seat->id}";
        Redis::del($key);
        Redis::set($key, (string) $owner->id, 'EX', 600);

        $this->actingAs($intruder)
            ->postJson(route('api.showtimes.lock', $showtime), ['seat_ids' => [$seat->id]])
            ->assertStatus(409);

        Redis::del($key);
    }
}