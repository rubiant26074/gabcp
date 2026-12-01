<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_dashboard_and_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/manpowers')->assertRedirect(route('login'));
        $this->get('/fixed-schedules')->assertRedirect(route('login'));
        $this->get('/tasks')->assertRedirect(route('login'));
        $this->getJson('/ajax/dashboard/summary')->assertUnauthorized();
        $this->postJson('/ajax/schedules/generate-today')->assertUnauthorized();
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke Dashboard');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'supervisor@ga.test',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'supervisor@ga.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertCookie(Auth::getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'supervisor@ga.test',
            'password' => 'secret123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'supervisor@ga.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
