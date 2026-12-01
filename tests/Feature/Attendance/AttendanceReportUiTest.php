<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Attendance\ReportComponent;
use App\Models\app\Entity\AssitAttendance;
use App\Models\sys\Rol;
use App\Models\User;
use App\Services\Attendance\AttendanceQueries;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 4. Consultas y PDF.
 */
class AttendanceReportUiTest extends TestCase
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

    public function test_plain_user_cannot_open_report_or_pdf(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);
        $this->actingAs($user);

        $this->get(route('admon.attendance.report'))->assertForbidden();
        $this->get(route('admon.attendance.report.pdf', ['finicial' => '2026-11-20', 'ffinal' => '2026-11-20']))->assertForbidden();
    }

    public function test_user_with_flag_can_open_report(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)->get(route('admon.attendance.report'))->assertOk();
    }

    public function test_pdf_endpoint_returns_a_pdf(): void
    {
        $this->withoutExceptionHandling();
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $response = $this->get(route('admon.attendance.report.pdf', [
            'finicial' => '2026-11-20',
            'ffinal' => '2026-11-20',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('pdf', $response->headers->get('content-type'));
    }

    public function test_group_format_uses_one_card_per_date_and_legacy_columns(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $worker = $this->workerWithRole(3002);
        $this->mark($worker, '2026-11-20', '08:00:00');

        Livewire::test(ReportComponent::class)
            ->set('finicial', '2026-11-20')
            ->set('ffinal', '2026-11-21')
            ->call('search')
            ->assertSee('UNIDAD OPERATIVA')
            ->assertSee('ENTRADA / SALIDA (Turnos)')
            ->assertSee('20-11-2026')
            ->assertSee('21-11-2026');
    }

    public function test_personal_format_shows_one_row_per_day(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $worker = $this->workerWithRole(3003);
        $this->mark($worker, '2026-11-20', '08:00:00');

        Livewire::test(ReportComponent::class)
            ->set('mode', 'personal')
            ->set('user_id', $worker->id)
            ->set('finicial', '2026-11-20')
            ->set('ffinal', '2026-11-21')
            ->call('search')
            ->assertSet('personalRows.0.date', '2026-11-20')
            ->assertSee('FECHA')
            ->assertSee('08:00:00');
    }

    public function test_pdf_view_uses_the_legacy_matrix_layout(): void
    {
        $html = view('admin.attendance.pdf', [
            'rows' => [],
            'dates' => app(AttendanceQueries::class)->dates('2026-11-20', '2026-11-20'),
            'absent' => [],
            'notes' => [],
            'finicial' => '2026-11-20',
            'ffinal' => '2026-11-20',
            'cargo' => null,
            'schedule' => null,
            'institucion' => null,
            'pescolar' => null,
            'autoridad' => null,
        ])->render();

        $this->assertStringContainsString('Formato de Asistencias', $html);
        $this->assertStringContainsString('REPÚBLICA BOLIVARIANA DE VENEZUELA', $html);
        $this->assertStringContainsString('DIAS', $html);
        $this->assertStringContainsString('H.ENT', $html);
        $this->assertStringContainsString('H.SAL', $html);
        $this->assertStringContainsString('Sello de la Institución', $html);
        $this->assertStringContainsString('frayluisamigoyara@hotmail.com', $html);
    }

    private function mark(User $worker, string $date, string $time, string $inOut = 'IN'): void
    {
        AssitAttendance::create([
            'user_id' => $worker->id,
            'work_id' => (string) $worker->work_id,
            'date' => $date,
            'time' => $time,
            'event_at' => $date.' '.$time,
            'in_out' => $inOut,
            'event_code' => '30038',
        ]);
    }

    public function test_livewire_search_shows_paired_marks(): void
    {
        $user = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($user);

        $worker = $this->workerWithRole(3001);
        AssitAttendance::create([
            'user_id' => $worker->id,
            'work_id' => '3001',
            'date' => '2026-11-20',
            'time' => '08:00:00',
            'event_at' => '2026-11-20 08:00:00',
            'in_out' => 'IN',
            'event_code' => '30038',
        ]);

        Livewire::test(ReportComponent::class)
            ->set('finicial', '2026-11-20')
            ->set('ffinal', '2026-11-20')
            ->call('search')
            ->assertSet('searched', true)
            ->assertSee('08:00:00');
    }
}
