<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Users\IndexComponent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 1.
 *
 * El flag is_attendance solo puede concederse desde una cuenta administradora,
 * incluso si un usuario no administrador manipula la petición Livewire.
 */
class AttendanceAccessGrantTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_enable_the_attendance_flag_through_livewire(): void
    {
        $actor = User::factory()->diagnostic()->create();
        $target = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($actor);

        Livewire::test(IndexComponent::class)
            ->call('edit', $target->id)
            ->set('is_attendance', true)
            ->call('save');

        $this->assertFalse($target->fresh()->isAttendance());
    }

    public function test_admin_can_enable_the_attendance_flag_through_livewire(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($actor);

        Livewire::test(IndexComponent::class)
            ->call('edit', $target->id)
            ->set('is_attendance', true)
            ->call('save');

        $this->assertTrue($target->fresh()->isAttendance());
    }

    public function test_granting_the_flag_is_written_to_the_binnacle(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($actor);

        Livewire::test(IndexComponent::class)
            ->call('edit', $target->id)
            ->set('is_attendance', true)
            ->call('save');

        $this->assertDatabaseHas('binnacle_entries', [
            'event_type' => 'attendance_access_changed',
            'subject_id' => $target->id,
        ]);
    }

    public function test_non_admin_does_not_see_the_attendance_switch(): void
    {
        $actor = User::factory()->diagnostic()->create();

        $this->actingAs($actor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('Acceso al módulo de asistencia');
    }
}
