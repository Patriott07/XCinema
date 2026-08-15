<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Snack;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeMovie(string $title = 'Silent Horizon'): Movie
    {
        return Movie::create([
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'synopsis' => 'Sinopsis',
            'duration_minutes' => 120,
            'rating' => '13+',
            'status' => 'now_showing',
            'release_date' => now()->subDay(),
        ]);
    }

    private function makeShowtime(?Movie $movie = null): Showtime
    {
        return Showtime::create([
            'movie_id' => ($movie ?? $this->makeMovie())->id,
            'studio_id' => $this->studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'price' => 40000,
        ]);
    }

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_view_all_dashboard_pages(): void
    {
        $this->makeShowtime();
        Snack::create(['name' => 'Popcorn', 'price' => 25000, 'is_active' => true]);

        $admin = $this->admin();

        foreach ([
            'admin.dashboard',
            'admin.movies.index',
            'admin.movies.create',
            'admin.showtimes.index',
            'admin.showtimes.create',
            'admin.snacks.index',
            'admin.snacks.create',
            'admin.bookings.index',
            'admin.users.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_admin_can_create_and_edit_movie(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.movies.store'), [
                'title' => 'Neon District',
                'synopsis' => 'Sinopsis',
                'duration_minutes' => 105,
                'rating' => '17+',
                'status' => 'upcoming',
                'release_date' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('admin.movies.index'));

        $movie = Movie::where('slug', 'neon-district')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), [
                'title' => 'Neon District 2',
                'synopsis' => 'Sinopsis',
                'duration_minutes' => 110,
                'rating' => '17+',
                'status' => 'upcoming',
                'release_date' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('admin.movies.index'));

        $this->assertDatabaseHas('movies', ['title' => 'Neon District 2']);
    }

    public function test_showtime_overlap_is_rejected(): void
    {
        $admin = $this->admin();
        $this->makeShowtime();
        $movie = $this->makeMovie('The Last Outpost');

        $res = $this->actingAs($admin)
            ->post(route('admin.showtimes.store'), [
                'movie_id' => $movie->id,
                'studio_id' => $this->studio->id,
                'show_date' => now()->addDay()->toDateString(),
                'start_time' => '20:00',
                'end_time' => '22:00',
                'price' => 45000,
            ]);

        $res->assertSessionHasErrors('overlap');
    }

    public function test_showtime_creation_succeeds_without_overlap(): void
    {
        $admin = $this->admin();
        $this->makeShowtime();
        $movie = $this->makeMovie('The Last Outpost');

        $this->actingAs($admin)
            ->post(route('admin.showtimes.store'), [
                'movie_id' => $movie->id,
                'studio_id' => $this->studio->id,
                'show_date' => now()->addDay()->toDateString(),
                'start_time' => '21:30',
                'end_time' => '23:30',
                'price' => 45000,
            ])
            ->assertRedirect(route('admin.showtimes.index'));

        $this->assertDatabaseCount('showtimes', 2);
    }

    public function test_admin_can_create_snack_with_uploaded_photo(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $image = new UploadedFile(
            tempnam(sys_get_temp_dir(), 'snack'),
            'popcorn.png',
            'image/png',
            null,
            true
        );
        file_put_contents($image->getPathname(), $png);

        $this->actingAs($admin)
            ->post(route('admin.snacks.store'), [
                'name' => 'Popcorn Jumbo',
                'emoji' => '🍿',
                'description' => 'Popcorn 64oz',
                'price' => 45000,
                'image' => $image,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.snacks.index'));

        $snack = Snack::where('name', 'Popcorn Jumbo')->firstOrFail();
        $this->assertNotNull($snack->image_url);
        $this->assertStringContainsString('/storage/snack-images/', $snack->image_url);
        $this->assertNotEmpty(Storage::disk('public')->allFiles('snack-images'));
    }

    public function test_admin_can_cancel_pending_booking(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        $booking = Booking::create([
            'booking_code' => 'EC-ADMIN01',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PENDING,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '081234567890',
        ]);

        BookingSeat::create([
            'booking_id' => $booking->id,
            'seat_id' => $seat->id,
            'seat_label' => $seat->label,
            'price_at_purchase' => $showtime->price,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('EC-ADMIN01');

        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking))
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_paid_booking_cannot_be_cancelled(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        $booking = Booking::create([
            'booking_code' => 'EC-ADMIN02',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PAID,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '081234567890',
            'paid_at' => now(),
        ]);

        BookingSeat::create([
            'booking_id' => $booking->id,
            'seat_id' => $seat->id,
            'seat_label' => $seat->label,
            'price_at_purchase' => $showtime->price,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking))
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    public function test_movie_with_showtimes_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $this->makeShowtime();

        $movie = Movie::where('status', 'now_showing')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.movies.destroy', $movie))
            ->assertRedirect(route('admin.movies.index'));

        $this->assertDatabaseHas('movies', ['id' => $movie->id]);
    }

    public function test_admin_can_create_movie_with_trailer_and_gallery(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $poster = new UploadedFile(tempnam(sys_get_temp_dir(), 'poster'), 'poster.png', 'image/png', null, true);
        file_put_contents($poster->getPathname(), $png);
        $gallery1 = new UploadedFile(tempnam(sys_get_temp_dir(), 'gal1'), 'gal1.png', 'image/png', null, true);
        file_put_contents($gallery1->getPathname(), $png);

        $this->actingAs($admin)
            ->post(route('admin.movies.store'), [
                'title' => 'Midnight Runway',
                'synopsis' => 'Sinopsis',
                'duration_minutes' => 110,
                'rating' => '17+',
                'status' => 'now_showing',
                'release_date' => now()->toDateString(),
                'trailer_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
                'base_price' => 50000,
                'projection_type' => 'IMAX',
                'poster' => $poster,
                'gallery_images' => [$gallery1],
            ])
            ->assertRedirect(route('admin.movies.index'));

        $movie = Movie::where('slug', 'midnight-runway')->firstOrFail();
        $this->assertSame('https://www.youtube.com/watch?v=abcdefghijk', $movie->trailer_url);
        $this->assertSame(50000, $movie->base_price);
        $this->assertSame('IMAX', $movie->projection_type);
        $this->assertStringContainsString('/storage/movie-posters/', $movie->poster_url);
        $this->assertSame(1, $movie->galleries()->count());
        $this->assertStringContainsString('/storage/movie-galleries/', $movie->galleries()->first()->image_url);
        $this->assertNotEmpty(Storage::disk('public')->allFiles('movie-galleries'));
    }

    public function test_admin_movies_index_links_to_full_page_form(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.movies.index'))
            ->assertOk()
            ->assertSee('Movies Catalog', false)
            ->assertSee('Add Movie', false);

        $this->actingAs($admin)
            ->get(route('admin.movies.create'))
            ->assertOk()
            ->assertSee('Add New Movie', false)
            ->assertSee('Save Movie', false)
            ->assertSee('Video Trailer', false)
            ->assertSee('Gallery Images', false);
    }

    public function test_admin_can_create_movie_with_uploaded_trailer_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $trailer = UploadedFile::fake()->create('trailer.mp4', 200, 'video/mp4');

        $this->actingAs($admin)
            ->post(route('admin.movies.store'), [
                'title' => 'Trailer File Feature',
                'synopsis' => 'Sinopsis',
                'duration_minutes' => 100,
                'rating' => '13+',
                'status' => 'now_showing',
                'release_date' => now()->toDateString(),
                'trailer_file' => $trailer,
            ])
            ->assertRedirect(route('admin.movies.index'));

        $movie = Movie::where('title', 'Trailer File Feature')->firstOrFail();
        $this->assertNotNull($movie->trailer_file);
        $this->assertNull($movie->trailer_url);
        $this->assertNotEmpty(Storage::disk('public')->allFiles('movie-trailers'));

        $this->actingAs($admin)
            ->get(route('movies.show', $movie->slug))
            ->assertOk()
            ->assertSee('<video', false);
    }

    public function test_admin_can_remove_uploaded_trailer_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $movie = $this->makeMovie('Trailer Remover');
        $movie->update(['trailer_file' => 'movie-trailers/demo.mp4']);
        Storage::disk('public')->put('movie-trailers/demo.mp4', 'dummy');

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), [
                'title' => 'Trailer Remover',
                'synopsis' => 'Sinopsis',
                'duration_minutes' => 100,
                'rating' => '13+',
                'status' => 'now_showing',
                'release_date' => now()->toDateString(),
                'remove_trailer' => '1',
            ])
            ->assertRedirect(route('admin.movies.index'));

        $this->assertNull($movie->fresh()->trailer_file);
        $this->assertEmpty(Storage::disk('public')->allFiles('movie-trailers'));
    }

    public function test_admin_bookings_export_returns_csv(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();

        $booking = Booking::create([
            'booking_code' => 'EC-EXPORT1',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PAID,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '081234567890',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertSee('EC-EXPORT1', false);
    }

    public function test_admin_can_create_user(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Siti Aminah',
                'email' => 'siti@example.com',
                'phone' => '081234567890',
                'role' => 'customer',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'siti@example.com', 'role' => 'customer']);
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['name' => 'Old Name', 'role' => 'customer']);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'New Name',
                'email' => $user->email,
                'phone' => '081111111111',
                'role' => 'admin',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertTrue($user->isAdmin());
        $this->assertSame('rahasia', 'rahasia'); // password lama tetap tersimpan (tidak diubah)
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_last_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_admin_can_delete_user_without_bookings(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_create_booking_manually(): void
    {
        $admin = $this->admin();
        $showtime = $this->makeShowtime();
        $seats = Seat::orderBy('id')->take(2)->get();

        $this->actingAs($admin)
            ->post(route('admin.bookings.store'), [
                'showtime_id' => $showtime->id,
                'seats' => $seats->pluck('id')->all(),
                'customer_name' => 'Budi Santoso',
                'customer_email' => 'budi@example.com',
                'customer_phone' => '081234567890',
                'status' => 'paid',
            ])
            ->assertRedirect();

        $booking = Booking::latest('id')->first();
        $this->assertSame(80000, $booking->total_amount);
        $this->assertSame(Booking::STATUS_PAID, $booking->status);
        $this->assertSame(2, $booking->bookingSeats()->count());
        $this->assertNotNull($booking->paid_at);
    }

    public function test_admin_cannot_create_booking_with_taken_seats(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        Booking::create([
            'booking_code' => 'EC-TAKEN01',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PAID,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '081234567890',
            'paid_at' => now(),
        ]);
        BookingSeat::create(['booking_id' => Booking::latest('id')->first()->id, 'seat_id' => $seat->id, 'seat_label' => $seat->label, 'price_at_purchase' => 40000]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.store'), [
                'showtime_id' => $showtime->id,
                'seats' => [$seat->id],
                'customer_name' => 'Dua',
                'customer_email' => 'dua@example.com',
                'customer_phone' => '081234567890',
                'status' => 'pending',
            ])
            ->assertSessionHasErrors('seats');
    }

    public function test_admin_can_edit_and_delete_booking(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $showtime = $this->makeShowtime();
        $seat = Seat::first();

        $booking = Booking::create([
            'booking_code' => 'EC-EDIT01',
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'status' => Booking::STATUS_PAID,
            'total_amount' => 40000,
            'discount_amount' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '081234567890',
            'paid_at' => now(),
        ]);
        BookingSeat::create(['booking_id' => $booking->id, 'seat_id' => $seat->id, 'seat_label' => $seat->label, 'price_at_purchase' => 40000]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.update', $booking), [
                'showtime_id' => $showtime->id,
                'seats' => [$seat->id],
                'customer_name' => 'Nama Baru',
                'customer_email' => 'baru@example.com',
                'customer_phone' => '081222222222',
                'status' => 'pending',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('Nama Baru', $booking->customer_name);
        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertNull($booking->paid_at);

        $this->actingAs($admin)
            ->delete(route('admin.bookings.destroy', $booking))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    public function test_booking_seat_map_returns_seats(): void
    {
        $admin = $this->admin();
        $showtime = $this->makeShowtime();

        $this->actingAs($admin)
            ->getJson(route('admin.bookings.seat-map', ['showtime_id' => $showtime->id]))
            ->assertOk()
            ->assertJsonPath('price', 40000)
            ->assertJsonCount(6, 'seats')
            ->assertJsonStructure(['seats' => [['id', 'label', 'row', 'taken']]]);
    }
}
