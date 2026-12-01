<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · flujo de login: página de destino para usuarios
 * sin rol y sin módulo al cual redirigir.
 */
class WelcomePageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_without_role_is_redirected_to_welcome_after_login(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('welcome'));
    }

    public function test_authenticated_user_without_role_visiting_login_goes_to_welcome(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect(route('welcome'));
    }

    public function test_welcome_page_is_rendered_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('welcome'))
            ->assertOk()
            ->assertSee('Bienvenido')
            ->assertSee('aún no tiene un módulo asignado');
    }

    public function test_guest_cannot_access_welcome_page(): void
    {
        $this->get(route('welcome'))->assertRedirect(route('login'));
    }
}
