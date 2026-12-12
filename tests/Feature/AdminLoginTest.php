<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_csrf_token(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('name="_token"', false);
    }

    public function test_admin_can_log_in_and_session_is_regenerated(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Correcta-123!']);
        $this->startSession();
        $before = session()->getId();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'Correcta-123!'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_wrong_password_fails_with_generic_message(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'mala'])
            ->assertSessionHasErrors(['email' => 'Esas credenciales no son válidas.']);
        $this->assertGuest();
    }

    public function test_non_admin_users_cannot_log_into_the_panel(): void
    {
        $user = User::factory()->create(['password' => 'Correcta-123!']);

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'Correcta-123!'])
            ->assertSessionHasErrors(['email' => 'Esas credenciales no son válidas.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_against_brute_force(): void
    {
        RateLimiter::clear('admin@pingui.test|127.0.0.1');
        $admin = User::factory()->admin()->create(['email' => 'admin@pingui.test', 'password' => 'Correcta-123!']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'mala-'.$i]);
        }

        // Incluso con la contraseña correcta, queda bloqueado.
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'Correcta-123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
    }

    public function test_login_validates_input(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'no-es-correo', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_can_log_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/logout')->assertStatus(405);
    }

    public function test_make_admin_command_rejects_weak_passwords(): void
    {
        $this->artisan('pingui:admin', ['email' => 'jefe@pingui.test', '--password' => '123456'])->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'jefe@pingui.test']);
    }

    public function test_make_admin_command_creates_an_admin(): void
    {
        $this->artisan('pingui:admin', ['email' => 'jefe@pingui.test', '--password' => 'Muy-Segura-2026!'])->assertSuccessful();
        $this->assertTrue(User::firstWhere('email', 'jefe@pingui.test')->isAdmin());
    }
}
