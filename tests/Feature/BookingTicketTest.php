<?php

namespace Tests\Feature;

use App\Mail\BookingTicketMail;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class BookingTicketTest extends TestCase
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

    private function makeBooking(User $user, Showtime $showtime): Booking
    {
        $seat = Seat::first();
        $booking = Booking::create([
            'booking_code' => 'EC-TEST1234',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PENDING,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => $user->phone,
        ]);

        BookingSeat::create([
            'booking_id' => $booking->id,
            'seat_id' => $seat->id,
            'seat_label' => $seat->label,
            'price_at_purchase' => $showtime->price,
        ]);

        return $booking;
    }

    public function test_owner_can_confirm_pending_booking_and_email_is_sent(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $booking = $this->makeBooking($user, $showtime);

        $this->actingAs($user)
            ->postJson(route('booking.confirm', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PAID,
        ]);

        Mail::assertSent(BookingTicketMail::class, function (BookingTicketMail $mail) use ($booking) {
            return $mail->hasTo($booking->customer_email);
        });
    }

    public function test_other_user_cannot_confirm_someone_elses_booking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $booking = $this->makeBooking($owner, $this->makeShowtime());

        $this->actingAs($other)
            ->postJson(route('booking.confirm', $booking->booking_code))
            ->assertForbidden();
    }

    public function test_paid_seats_are_shown_as_sold_on_seat_selection_page(): void
    {
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $booking = $this->makeBooking($user, $showtime);
        $booking->update(['status' => Booking::STATUS_PAID, 'paid_at' => now()]);

        Redis::del("lock:showtime:{$showtime->id}:seat:" . Seat::first()->id);

        $this->actingAs($user)
            ->get(route('booking.seats', $showtime->id))
            ->assertOk()
            ->assertSee('\\u0022status\\u0022:\\u0022sold\\u0022', false);
    }

    public function test_seat_with_pending_booking_is_not_lockable_by_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $showtime = $this->makeShowtime();
        $this->makeBooking($owner, $showtime);

        $seat = Seat::first();
        Redis::del("lock:showtime:{$showtime->id}:seat:{$seat->id}");

        $this->actingAs($other)
            ->postJson(route('api.showtimes.lock', $showtime), ['seat_ids' => [$seat->id]])
            ->assertStatus(409)
            ->assertJsonFragment(['reason' => 'already_booked']);
    }

    public function test_paid_booking_ticket_pdf_can_be_downloaded(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->update(['status' => Booking::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($user)
            ->get(route('booking.ticket', $booking->booking_code))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pending_booking_cannot_download_ticket(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());

        $this->actingAs($user)
            ->get(route('booking.ticket', $booking->booking_code))
            ->assertForbidden();
    }

    public function test_my_tickets_lists_users_bookings(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());

        $this->actingAs($user)
            ->get(route('my-tickets'))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('MENUNGGU');

        $other = User::factory()->create();
        $this->actingAs($other)
            ->get(route('my-tickets'))
            ->assertOk()
            ->assertDontSee($booking->booking_code);
    }

    public function test_stale_pending_booking_is_auto_expired_when_viewing_my_tickets(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->created_at = now()->subMinutes(20); $booking->save();

        $this->actingAs($user)
            ->get(route('my-tickets'))
            ->assertOk()
            ->assertSee('KEDALUWARSA');

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
    }

    public function test_confirm_is_rejected_for_expired_booking(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->created_at = now()->subMinutes(20); $booking->save();

        $this->actingAs($user)
            ->postJson(route('booking.confirm', $booking->booking_code))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
    }

    public function test_command_expires_stale_pending_bookings(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->created_at = now()->subMinutes(20); $booking->save();

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
    }

    public function test_seats_page_lazy_expires_stale_pending_booking(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->created_at = now()->subMinutes(20); $booking->save();

        $this->actingAs($user)
            ->get(route('booking.seats', $booking->showtime_id))
            ->assertOk();

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
    }

    public function test_checkout_page_renders_with_snacks(): void
    {
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();
        $snack = Snack::create([
            'name' => 'Popcorn Reguler',
            'emoji' => '🍿',
            'price' => 25000,
            'is_active' => true,
        ]);

        Redis::set("lock:showtime:{$showtime->id}:seat:{$seat->id}", (string) $user->id, 'EX', 600);

        $this->actingAs($user)
            ->get(route('booking.checkout', ['showtime' => $showtime->id]).'?seat_ids%5B%5D='.$seat->id)
            ->assertOk()
            ->assertSee('Pesan Makanan', false)
            ->assertSee($snack->name);
    }

    public function test_owner_can_get_snap_token_to_resume_payment(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());

        $this->actingAs($user)
            ->postJson(route('booking.pay', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['snap_token', 'midtrans_configured']]);
    }

    public function test_other_user_cannot_get_snap_token_for_someone_elses_booking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $booking = $this->makeBooking($owner, $this->makeShowtime());

        $this->actingAs($other)
            ->postJson(route('booking.pay', $booking->booking_code))
            ->assertForbidden();
    }

    public function test_paid_booking_returns_redirect_when_resuming_payment(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->update(['status' => Booking::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($user)
            ->postJson(route('booking.pay', $booking->booking_code))
            ->assertStatus(422)
            ->assertJsonPath('redirect', route('booking.success', $booking->booking_code));
    }

    public function test_expired_booking_cannot_resume_payment(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());
        $booking->created_at = now()->subMinutes(20); $booking->save();

        $this->actingAs($user)
            ->postJson(route('booking.pay', $booking->booking_code))
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_pending_page_shows_pay_button(): void
    {
        $user = User::factory()->create();
        $booking = $this->makeBooking($user, $this->makeShowtime());

        $this->actingAs($user)
            ->get(route('booking.pending', $booking->booking_code))
            ->assertOk()
            ->assertSee('Bayar Sekarang', false)
            ->assertSee('Lihat Pemesanan Saya', false);
    }

    public function test_checkout_process_with_snacks_builds_booking_and_pickup_code(): void
    {
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();
        $snack = Snack::create([
            'name' => 'Popcorn Reguler',
            'emoji' => '🍿',
            'price' => 25000,
            'is_active' => true,
        ]);

        Redis::set("lock:showtime:{$showtime->id}:seat:{$seat->id}", (string) $user->id, 'EX', 600);

        $response = $this->actingAs($user)
            ->postJson(route('booking.checkout.process', $showtime->id), [
                'seat_ids' => [$seat->id],
                'snack_items' => [
                    ['snack_id' => $snack->id, 'qty' => 2],
                ],
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '081234567890',
            ]);

        $response->assertCreated()->assertJsonPath('success', true);

        $booking = Booking::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(90000, (int) $booking->total_amount);
        $this->assertSame(50000, (int) $booking->snack_total);
        $this->assertNotNull($booking->food_pickup_code);
        $this->assertDatabaseHas('booking_snacks', [
            'booking_id' => $booking->id,
            'snack_id' => $snack->id,
            'quantity' => 2,
            'price_at_purchase' => 25000,
        ]);
    }

    public function test_checkout_process_without_snacks_has_no_pickup_code(): void
    {
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        Redis::set("lock:showtime:{$showtime->id}:seat:{$seat->id}", (string) $user->id, 'EX', 600);

        $this->actingAs($user)
            ->postJson(route('booking.checkout.process', $showtime->id), [
                'seat_ids' => [$seat->id],
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '081234567890',
            ])
            ->assertCreated();

        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($booking->food_pickup_code);
        $this->assertSame(0, (int) $booking->snack_total);
    }
}
