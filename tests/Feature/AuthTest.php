<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function register_page_renders(): void
    {
        $this->get(route('register'))->assertOk();
    }

    #[Test]
    public function login_page_renders(): void
    {
        $this->get(route('login'))->assertOk();
    }

    #[Test]
    public function register_creates_customer_and_logs_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'عميل جديد',
            'email' => 'new@baraaapps.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::where('email', 'new@baraaapps.com')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertTrue($user->isCustomer());
    }

    #[Test]
    public function register_validation_fails_on_short_password(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'عميل جديد',
            'email' => 'new@baraaapps.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new@baraaapps.com']);
    }

    #[Test]
    public function login_with_valid_credentials_authenticates(): void
    {
        $user = User::factory()->create([
            'email' => 'user@baraaapps.com',
            'password' => 'secret123',
            'role' => 'customer',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'user@baraaapps.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function login_with_wrong_password_fails(): void
    {
        User::factory()->create([
            'email' => 'user@baraaapps.com',
            'password' => 'secret123',
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'user@baraaapps.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    #[Test]
    public function guest_is_redirected_from_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    #[Test]
    public function customer_is_forbidden_from_admin(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_open_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    #[Test]
    public function vendor_is_forbidden_from_admin(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    #[Test]
    public function role_helpers_work(): void
    {
        $this->assertTrue(User::factory()->make(['role' => 'admin'])->isAdmin());
        $this->assertTrue(User::factory()->make(['role' => 'vendor'])->isVendor());
        $this->assertTrue(User::factory()->make(['role' => 'customer'])->isCustomer());
        $this->assertFalse(User::factory()->make(['role' => 'customer'])->isAdmin());
    }
}
