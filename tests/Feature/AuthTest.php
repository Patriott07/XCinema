<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'name' => 'Admin Bioskop',
            'email' => 'admin@ecinema.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::factory()->create([
            'name' => 'Customer Demo',
            'email' => 'user@ecinema.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    public function test_guest_can_view_login_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Welcome Back');
    }

    public function test_guest_can_view_register_page(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create Your Account');
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'role' => 'customer']);
        $this->assertAuthenticated();
    }

    public function test_register_validates_password_policy(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors(['password']);
    }

    public function test_customer_can_login_and_is_redirected_home(): void
    {
        $this->post(route('login.submit'), [
            'email' => 'user@ecinema.test',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }

    public function test_admin_can_login_and_is_redirected_to_dashboard(): void
    {
        $this->post(route('login.submit'), [
            'email' => 'admin@ecinema.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $this->post(route('login.submit'), [
            'email' => 'user@ecinema.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $this->actingAs(User::where('email', 'user@ecinema.test')->first())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $this->actingAs(User::where('email', 'user@ecinema.test')->first())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logged_in_user_redirected_away_from_login(): void
    {
        $this->actingAs(User::where('email', 'user@ecinema.test')->first())
            ->get(route('login'))
            ->assertRedirect(route('home'));
    }
}
