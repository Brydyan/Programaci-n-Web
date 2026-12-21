<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_login_page_on_tenant_subdomain_shows_tenant_name(): void
    {
        Tenant::create(['name' => 'Acme Corp', 'slug' => 'acme']);

        $this->get('http://acme.localhost/login')
            ->assertOk()
            ->assertSee('Inicia sesión en')
            ->assertSee('Acme Corp');
    }

    public function test_login_page_on_central_domain_has_no_tenant_subtitle(): void
    {
        $this->get('http://localhost/login')
            ->assertOk()
            ->assertDontSee('Inicia sesión en');
    }

    public function test_login_page_has_password_visibility_toggle(): void
    {
        $this->get('http://localhost/login')
            ->assertOk()
            ->assertSee('x-data="{ show: false }"', false)
            ->assertSee("show ? 'text' : 'password'", false)
            ->assertSee('x-on:click="show = ! show"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
