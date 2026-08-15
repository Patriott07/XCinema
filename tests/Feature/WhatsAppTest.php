<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\BookingSnack;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
use App\Models\Studio;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['whatsapp.fonnte.token' => null]);

        $this->user = User::factory()->create();

        $studio = Studio::create(['name' => 'Studio A', 'capacity' => 20, 'total_rows' => 4, 'total_columns' => 5]);
        $seat = Seat::create(['studio_id' => $studio->id, 'row_number' => 1, 'seat_number' => 1, 'label' => 'A1']);

        $movie = Movie::create([
            'title' => 'WA Test Film',
            'slug' => 'wa-test-film',
            'synopsis' => 'Sinopsis',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);

        $showtime = Showtime::create([
            'movie_id' => $movie->id,
            'studio_id' => $studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 40000,
        ]);

        $snack = Snack::create(['name' => 'Popcorn', 'price' => 20000, 'is_active' => true]);

        $this->booking = Booking::create([
            'booking_code' => Booking::generateBookingCode(),
            'user_id' => $this->user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PENDING,
            'total_amount' => 60000,
            'discount_amount' => 0,
            'snack_total' => 20000,
            'food_pickup_code' => Booking::generateFoodPickupCode(),
            'customer_name' => $this->user->name,
            'customer_email' => $this->user->email,
            'customer_phone' => '081299887766',
        ]);

        BookingSeat::create([
            'booking_id' => $this->booking->id,
            'seat_id' => $seat->id,
            'seat_label' => $seat->label,
            'price_at_purchase' => 40000,
        ]);

        BookingSnack::create([
            'booking_id' => $this->booking->id,
            'snack_id' => $snack->id,
            'snack_name' => $snack->name,
            'price_at_purchase' => $snack->price,
            'quantity' => 1,
        ]);
    }

    public function test_ticket_message_contains_booking_pickup_and_detail(): void
    {
        $message = app(WhatsAppService::class)->ticketMessage($this->booking->fresh());

        $this->assertStringContainsString($this->booking->booking_code, $message);
        $this->assertStringContainsString($this->booking->food_pickup_code, $message);
        $this->assertStringContainsString('WA Test Film', $message);
        $this->assertStringContainsString('A1', $message);
        $this->assertStringContainsString('Popcorn', $message);
    }

    public function test_confirm_sends_whatsapp_ticket_when_configured(): void
    {
        config(['whatsapp.fonnte.token' => 'test-token']);
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $this->actingAs($this->user)
            ->post(route('booking.confirm', $this->booking->booking_code))
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.fonnte.com/send')
                && $request->hasHeader('Authorization', 'test-token')
                && $request['target'] === '081299887766'
                && str_contains($request['message'], $this->booking->booking_code);
        });
    }

    public function test_confirm_skips_whatsapp_when_not_configured(): void
    {
        Http::fake();

        $this->actingAs($this->user)
            ->post(route('booking.confirm', $this->booking->booking_code))
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.fonnte.com'));
    }
}