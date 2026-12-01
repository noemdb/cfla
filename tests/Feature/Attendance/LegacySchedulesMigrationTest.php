<?php

namespace Tests\Feature\Attendance;

use App\Models\app\Entity\AssitSchedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Verifica el catálogo legacy insertado por la migración de datos. */
class LegacySchedulesMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_migration_seeded_all_legacy_schedules_with_original_ids(): void
    {
        $this->assertSame(18, AssitSchedule::count());

        $schedule = AssitSchedule::find(8);

        $this->assertNotNull($schedule);
        $this->assertSame('PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 2DA ETAPA', $schedule->name);
        $this->assertSame('SEMANAL', $schedule->frecuency);
        $this->assertSame('true', $schedule->status);
    }

    public function test_only_active_schedules_are_offered_in_selects(): void
    {
        $options = AssitSchedule::options();

        $this->assertCount(11, $options);
        $this->assertTrue($options->has(8));
        $this->assertFalse($options->has(1));
    }
}
