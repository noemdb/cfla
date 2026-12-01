<?php

namespace Tests\Feature\Attendance;

use App\Models\app\Entity\AssitAttendance;
use App\Models\sys\Rol;
use App\Models\User;
use App\Services\Attendance\AttendanceQueries;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 4.
 * Consultas compartidas y emparejamiento por evento, no por chunk(2).
 */
class AttendanceQueriesTest extends TestCase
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

    private function mark(User $user, string $date, string $time, string $inOut = 'IN', string $code = '30038'): void
    {
        AssitAttendance::create([
            'user_id' => $user->id,
            'work_id' => (string) $user->work_id,
            'card_id' => 'T-'.$user->work_id,
            'date' => $date,
            'time' => $time,
            'event_at' => $date.' '.$time,
            'in_out' => $inOut,
            'event_code' => $code,
        ]);
    }

    public function test_personal_query_returns_only_the_requested_worker_and_range(): void
    {
        $user = $this->workerWithRole(2001);
        $other = $this->workerWithRole(2002);

        $this->mark($user, '2026-11-20', '08:00:00');
        $this->mark($user, '2026-11-22', '08:00:00');
        $this->mark($other, '2026-11-20', '09:00:00');

        $marks = app(AttendanceQueries::class)->personal($user->id, '2026-11-20', '2026-11-20');

        $this->assertCount(1, $marks);
        $this->assertSame('2001', $marks->first()->work_id);
    }

    public function test_grouped_query_uses_active_role_filters(): void
    {
        $user = $this->workerWithRole(2003);
        $this->mark($user, '2026-11-20', '08:00:00');

        $rows = app(AttendanceQueries::class)->grouped('2026-11-20', '2026-11-20');

        $this->assertTrue($rows->contains(fn ($row) => (int) $row->id === $user->id));
    }

    public function test_absent_workers_are_those_with_role_but_no_mark_in_range(): void
    {
        $present = $this->workerWithRole(2004);
        $absent = $this->workerWithRole(2005);
        $this->mark($present, '2026-11-20', '08:00:00');

        $rows = app(AttendanceQueries::class)->absent('2026-11-20', '2026-11-20');

        $this->assertTrue($rows->contains(fn ($row) => (int) $row->id === $absent->id));
        $this->assertFalse($rows->contains(fn ($row) => (int) $row->id === $present->id));
    }

    public function test_dates_and_format_for_date_follow_the_legacy_shape(): void
    {
        $worker = $this->workerWithRole(2007);
        $this->mark($worker, '2026-11-20', '08:00:00');

        $queries = app(AttendanceQueries::class);

        $this->assertCount(3, $queries->dates('2026-11-20', '2026-11-22'));

        $rows = $queries->formatForDate('2026-11-20');
        $found = $rows->firstWhere('id', $worker->id);

        $this->assertNotNull($found);
        $this->assertCount(1, $found->dayMarks);
        $this->assertSame('ADMINISTRACION', $found->area);
    }

    public function test_matrix_indexes_marks_by_worker_and_date_for_the_pdf(): void
    {
        $worker = $this->workerWithRole(2008);
        $this->mark($worker, '2026-11-20', '08:00:00');

        $matrix = app(AttendanceQueries::class)->matrix('2026-11-20', '2026-11-20');
        $found = $matrix->firstWhere('id', $worker->id);

        $this->assertNotNull($found);
        $this->assertTrue($found->markMatrix->has($worker->id.'|2026-11-20'));
    }

    public function test_marks_are_paired_by_order_when_device_only_reports_in(): void
    {
        $user = $this->workerWithRole(2009);
        $this->mark($user, '2026-11-20', '08:00:00', 'IN');
        $this->mark($user, '2026-11-20', '12:00:00', 'IN');
        $this->mark($user, '2026-11-20', '13:00:00', 'IN');
        $this->mark($user, '2026-11-20', '17:00:00', 'IN');

        $pairs = app(AttendanceQueries::class)->pairMarks(
            app(AttendanceQueries::class)->personal($user->id, '2026-11-20', '2026-11-20')
        );

        $this->assertCount(2, $pairs);
        $this->assertSame('08:00:00', $pairs[0]['in']->time);
        $this->assertSame('12:00:00', $pairs[0]['out']->time);
        $this->assertSame('13:00:00', $pairs[1]['in']->time);
        $this->assertSame('17:00:00', $pairs[1]['out']->time);
    }

    public function test_first_and_last_mark_are_used_for_the_pdf_exit_column(): void
    {
        $user = $this->workerWithRole(2010);
        $this->mark($user, '2026-11-20', '08:00:00', 'IN');
        $this->mark($user, '2026-11-20', '12:30:00', 'IN');
        $this->mark($user, '2026-11-20', '17:45:00', 'IN');

        $marks = app(AttendanceQueries::class)->personal($user->id, '2026-11-20', '2026-11-20');
        $entryExit = app(AttendanceQueries::class)->firstAndLast($marks);

        $this->assertSame('08:00:00', $entryExit['in']->time);
        $this->assertSame('17:45:00', $entryExit['out']->time);
    }

    public function test_marks_are_paired_by_event_and_unpaired_are_visible(): void
    {
        $user = $this->workerWithRole(2006);
        $this->mark($user, '2026-11-20', '08:00:00', 'IN');
        $this->mark($user, '2026-11-20', '12:00:00', 'OUT');
        $this->mark($user, '2026-11-20', '13:00:00', 'IN');

        $pairs = app(AttendanceQueries::class)->pairMarks(
            app(AttendanceQueries::class)->personal($user->id, '2026-11-20', '2026-11-20')
        );

        $this->assertCount(2, $pairs);
        $this->assertSame('08:00:00', $pairs[0]['in']->time);
        $this->assertSame('12:00:00', $pairs[0]['out']->time);
        $this->assertNull($pairs[1]['out']);
    }
}
