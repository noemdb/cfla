<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Attendance\ScheduleComponent;
use App\Models\app\Entity\AssitHour;
use App\Models\app\Entity\AssitSchedule;
use App\Models\sys\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 3. Jerarquía y asignación por rol vigente.
 */
class AttendanceScheduleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_plain_user_cannot_open_schedules(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.schedules'))->assertForbidden();
    }

    public function test_schedule_hierarchy_can_be_created_with_correct_parents(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        Livewire::test(ScheduleComponent::class)
            ->set('name', 'Horario Oficina')
            ->set('description', 'Jornada administrativa')
            ->set('number_turn', 1)
            ->call('saveSchedule')
            ->set('weekName', 'Semana 1')
            ->call('addWeek')
            ->set('dayName', 'Lunes')
            ->call('addDay')
            ->set('turnName', 'Mañana')
            ->call('addTurn')
            ->set('hourH', 8)
            ->set('hourM', 0)
            ->call('addHour');

        $hour = AssitHour::first();
        $this->assertNotNull($hour);
        $this->assertSame(8, (int) $hour->h);
        $this->assertSame('Mañana', $hour->turn->name);
        $this->assertSame('Lunes', $hour->turn->day->name);
        $this->assertSame('Semana 1', $hour->turn->day->week->name);
        $this->assertSame('Horario Oficina', $hour->turn->day->week->schedule->name);
    }

    public function test_worker_assignment_updates_the_eligible_role(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $schedule = AssitSchedule::create([
            'name' => 'Horario Asignado',
            'number_turn' => 1,
            'description' => 'Prueba',
            'frecuency' => 'SEMANAL',
            'status' => 'true',
        ]);

        $worker = User::factory()->create(['work_id' => 4001]);
        $rol = Rol::create([
            'user_id' => $worker->id,
            'area' => 'ADMINISTRACION',
            'rol' => 'ASISTENTE',
            'descripcion' => '',
            'finicial' => now()->subYear()->toDateString(),
            'ffinal' => now()->addYear()->toDateString(),
            'group' => 'imployeds',
            'status_schedule' => true,
        ]);

        Livewire::test(ScheduleComponent::class)
            ->set('workerRolId', $rol->id)
            ->set('workerScheduleId', $schedule->id)
            ->call('assignWorker');

        $this->assertSame($schedule->id, (int) $rol->fresh()->assit_schedule_id);
    }

    public function test_toggle_status_keeps_history_with_logical_deactivation(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $schedule = AssitSchedule::create([
            'name' => 'Horario Inactivo',
            'number_turn' => 1,
            'description' => 'Prueba',
            'frecuency' => 'SEMANAL',
            'status' => 'true',
        ]);

        Livewire::test(ScheduleComponent::class)->call('toggleStatus', $schedule->id);

        $this->assertSame('false', $schedule->fresh()->status);
        $this->assertCount(0, AssitSchedule::options()->where('id', $schedule->id)->all());
    }
}
