<?php

namespace Tests\Feature\Attendance;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 1.
 *
 * Contrato de autorización del módulo: únicamente is_attendance = 1.
 * Ser administrador no concede acceso por sí solo.
 * Estas pruebas no tocan la BD: verifican la Gate de forma aislada.
 */
class AttendanceAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_plain_user_is_denied_by_manage_attendance_gate(): void
    {
        $user = new User(['is_admin' => false, 'is_attendance' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('manage-attendance'));
    }

    public function test_user_with_attendance_flag_can_manage_attendance(): void
    {
        $user = new User(['is_admin' => false, 'is_attendance' => true]);

        $this->assertTrue(Gate::forUser($user)->allows('manage-attendance'));
    }

    public function test_admin_without_the_flag_cannot_manage_attendance(): void
    {
        $user = new User(['is_admin' => true, 'is_attendance' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('manage-attendance'));
    }

    public function test_plain_user_cannot_open_attendance_module(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.index'))->assertForbidden();
    }

    public function test_user_with_attendance_flag_can_open_attendance_module(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'is_attendance' => true]);

        $this->actingAs($user)->get(route('admon.attendance.index'))->assertOk();
    }

    public function test_admin_without_the_flag_cannot_open_attendance_module(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.index'))->assertForbidden();
    }

    public function test_admin_with_flag_can_open_attendance_module(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);

        $this->actingAs($user)->get(route('admon.attendance.index'))->assertOk();
    }

    public function test_user_with_only_attendance_flag_lands_in_attendance_after_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'is_admin' => false,
            'is_attendance' => true,
        ]);

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('admon.attendance.index'));
    }

    public function test_authenticated_user_with_flag_visiting_login_goes_to_attendance(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)->get('/login')
            ->assertRedirect(route('admon.attendance.index'));
    }

    public function test_module_is_served_under_admon_prefix(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)->get('/admon/attendance')->assertOk();
        $this->actingAs($user)->get('/admin/attendance')->assertNotFound();
    }
}
