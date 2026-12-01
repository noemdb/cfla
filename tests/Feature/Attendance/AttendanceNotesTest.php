<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Attendance\NoteComponent;
use App\Livewire\Admin\Attendance\ReportComponent;
use App\Models\app\Entity\AssitAttendance;
use App\Models\sys\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 5. Reglas aprobadas:
 * is_attendance habilita el registro (admin incluido), sin aprobación, con auditoría,
 * asociados a trabajador+fecha/rango y solo informativos en reportes.
 */
class AttendanceNotesTest extends TestCase
{
    use DatabaseTransactions;

    private function workerWithRole(int $workId): User
    {
        $user = User::factory()->create(['work_id' => $workId]);
        Rol::create([
            'user_id' => $user->id,
            'area' => 'ADMINISTRACION',
            'rol' => 'ASISTENTE',
            'descripcion' => '',
            'finicial' => now()->subYear()->toDateString(),
            'ffinal' => now()->addYear()->toDateString(),
            'group' => 'imployeds',
            'status_schedule' => true,
        ]);

        return $user;
    }

    public function test_plain_user_cannot_open_notes(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.notes'))->assertForbidden();
    }

    public function test_user_with_flag_can_create_an_audited_note(): void
    {
        $actor = User::factory()->create(['is_attendance' => true]);
        $worker = User::factory()->create(['work_id' => 5001]);
        $this->actingAs($actor);

        Livewire::test(NoteComponent::class)
            ->set('user_id', $worker->id)
            ->set('date', '2026-11-20')
            ->set('time_start', '08:00')
            ->set('time_end', '09:00')
            ->set('type', 'PERMISO')
            ->set('description', 'Permiso médico justificado')
            ->call('create');

        $this->assertDatabaseHas('attendance_notes', [
            'user_id' => $worker->id,
            'date' => '2026-11-20',
            'type' => 'PERMISO',
            'description' => 'Permiso médico justificado',
            'created_by' => $actor->id,
        ]);
        $this->assertDatabaseHas('binnacle_entries', [
            'event_type' => 'attendance_note_created',
            'subject_id' => $worker->id,
        ]);
    }

    public function test_note_can_be_annulled_and_the_action_is_audited(): void
    {
        $actor = User::factory()->admin()->create(['is_attendance' => true]);
        $worker = User::factory()->create(['work_id' => 5002]);
        $this->actingAs($actor);

        $component = Livewire::test(NoteComponent::class)
            ->set('user_id', $worker->id)
            ->set('date', '2026-11-20')
            ->set('description', 'Observación de prueba')
            ->call('create');

        $noteId = \App\Models\app\Entity\AttendanceNote::first()->id;

        $component->call('annul', $noteId);

        $this->assertNotNull(\App\Models\app\Entity\AttendanceNote::withTrashed()->find($noteId)->deleted_at);
        $this->assertDatabaseHas('binnacle_entries', [
            'event_type' => 'attendance_note_annulled',
            'subject_id' => $worker->id,
        ]);
    }

    public function test_note_is_informational_and_appears_in_the_report(): void
    {
        $actor = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($actor);

        $worker = $this->workerWithRole(5003);
        AssitAttendance::create([
            'user_id' => $worker->id,
            'work_id' => '5003',
            'date' => '2026-11-20',
            'time' => '08:00:00',
            'event_at' => '2026-11-20 08:00:00',
            'in_out' => 'IN',
            'event_code' => '30038',
        ]);

        Livewire::test(NoteComponent::class)
            ->set('user_id', $worker->id)
            ->set('date', '2026-11-20')
            ->set('description', 'Nota informativa visible')
            ->call('create');

        Livewire::test(ReportComponent::class)
            ->set('finicial', '2026-11-20')
            ->set('ffinal', '2026-11-20')
            ->call('search')
            ->assertSee('Nota informativa visible')
            ->assertSee('08:00:00');

        $this->assertSame(1, AssitAttendance::where('work_id', '5003')->count());
    }
}
