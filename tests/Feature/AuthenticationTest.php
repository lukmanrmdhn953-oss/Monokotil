<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_registration_creates_customer_even_when_admin_role_is_submitted(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Rani Putri',
            'email' => 'rani@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'rani@example.test')->firstOrFail();

        $this->assertSame('customer', $user->role);
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('customer.dashboard'));
    }

    public function test_customer_can_login_and_logout_but_cannot_open_admin(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_can_open_admin_page_and_guest_is_sent_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_customer_pages_render_responsive_blade_layout(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('KOPI PILIHAN');
        $this->get(route('register'))->assertOk()->assertSee('Daftar sebagai customer');
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke akun');
    }
}
