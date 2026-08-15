<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSnack;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FnbDashboardTest extends TestCase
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

    private function makeBooking(bool $paid = true, string $foodStatus = Booking::FOOD_WAITING, string $code = 'FM-ABC123'): Booking
    {
        $user = User::factory()->create();
        $uniq = strtolower(Str::random(6));
        $movie = Movie::create([
            'title' => 'FNB Test Film '.$uniq,
            'slug' => 'fnb-test-film-'.$uniq,
            'synopsis' => 'Sinopsis',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);
        $showtime = Showtime::create([
            'movie_id' => $movie->id,
            'studio_id' => $this->studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 40000,
        ]);
        $snack = Snack::create(['name' => 'Popcorn', 'price' => 20000, 'is_active' => true]);

        $booking = Booking::create([
            'booking_code' => 'EC-'.strtoupper(substr(uniqid(), -6)),
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => $paid ? Booking::STATUS_PAID : Booking::STATUS_PENDING,
            'total_amount' => 60000,
            'discount_amount' => 0,
            'snack_total' => 20000,
            'food_pickup_code' => $code,
            'food_status' => $paid ? $foodStatus : null,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '08123456789',
            'paid_at' => $paid ? now() : null,
        ]);

        BookingSnack::create([
            'booking_id' => $booking->id,
            'snack_id' => $snack->id,
            'snack_name' => $snack->name,
            'price_at_purchase' => $snack->price,
            'quantity' => 1,
        ]);

        return $booking;
    }

    public function test_guest_is_redirected_from_fnb_dashboard(): void
    {
        $this->get(route('fnb.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_fnb_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('fnb.dashboard'))
            ->assertForbidden();
    }

    public function test_staff_can_access_fnb_dashboard(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('fnb.dashboard'))
            ->assertOk()
            ->assertSee('Loket F&amp;B', false)
            ->assertSee('Menunggu', false);
    }

    public function test_admin_can_access_fnb_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('fnb.dashboard'))->assertOk();
    }

    public function test_orders_endpoint_lists_waiting_orders(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->makeBooking();

        $res = $this->actingAs($staff)
            ->getJson(route('fnb.orders', ['status' => 'waiting']))
            ->assertOk()
            ->assertJsonPath('stats.waiting', 1)
            ->assertJsonPath('orders.0.code', 'FM-ABC123')
            ->assertJsonPath('orders.0.status', 'waiting')
            ->assertJsonCount(1, 'orders');
    }

    public function test_orders_endpoint_filters_by_status_and_search(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->makeBooking();
        $this->makeBooking(true, Booking::FOOD_COMPLETED);

        $this->actingAs($staff)
            ->getJson(route('fnb.orders', ['status' => 'completed']))
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('stats.completed', 1);

        $this->actingAs($staff)
            ->getJson(route('fnb.orders', ['status' => 'all', 'search' => 'XYZ']))
            ->assertJsonCount(0, 'orders');
    }

    public function test_staff_can_complete_a_food_order(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $booking = $this->makeBooking();

        $this->actingAs($staff)
            ->postJson(route('fnb.orders.complete', $booking))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(Booking::FOOD_COMPLETED, $booking->fresh()->food_status);
    }

    public function test_booking_without_snacks_cannot_be_completed(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $user = User::factory()->create();
        $movie = Movie::create([
            'title' => 'No Food Film',
            'slug' => 'no-food-film',
            'synopsis' => 'Sinopsis',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);
        $showtime = Showtime::create([
            'movie_id' => $movie->id,
            'studio_id' => $this->studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 40000,
        ]);
        $booking = Booking::create([
            'booking_code' => 'EC-NOSNACK',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PAID,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'snack_total' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '08123456789',
            'paid_at' => now(),
        ]);

        $this->actingAs($staff)
            ->postJson(route('fnb.orders.complete', $booking))
            ->assertNotFound();
    }
}