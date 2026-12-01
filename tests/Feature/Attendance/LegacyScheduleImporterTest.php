<?php

namespace Tests\Feature\Attendance;

use App\Services\Attendance\LegacyScheduleImporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001: importación de horarios legacy conservando IDs.
 */
class LegacyScheduleImporterTest extends TestCase
{
    use DatabaseTransactions;

    private function legacyRow(int $id, string $name): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'number_turn' => 1,
            'description' => 'Horario importado',
            'observations' => null,
            'frecuency' => 'SEMANAL',
            'status' => 'true',
            'created_at' => '2026-11-01 08:00:00',
            'updated_at' => '2026-11-01 08:00:00',
        ];
    }

    public function test_import_preserves_legacy_ids(): void
    {
        $result = app(LegacyScheduleImporter::class)->import(collect([
            $this->legacyRow(9901, 'HORARIO PRUEBA A'),
            $this->legacyRow(9902, 'HORARIO PRUEBA B'),
        ]));

        $this->assertSame(2, $result['inserted']);
        $this->assertSame(0, $result['updated']);
        $this->assertDatabaseHas('assit_schedules', ['id' => 9901, 'name' => 'HORARIO PRUEBA A']);
        $this->assertDatabaseHas('assit_schedules', ['id' => 9902, 'name' => 'HORARIO PRUEBA B']);
    }

    public function test_import_is_idempotent_and_updates_existing_rows(): void
    {
        $importer = app(LegacyScheduleImporter::class);

        $importer->import(collect([$this->legacyRow(9903, 'HORARIO ORIGINAL')]));
        $second = $importer->import(collect([$this->legacyRow(9903, 'HORARIO ACTUALIZADO')]));

        $this->assertSame(0, $second['inserted']);
        $this->assertSame(1, $second['updated']);
        $this->assertSame('HORARIO ACTUALIZADO', DB::table('assit_schedules')->where('id', 9903)->value('name'));
        $this->assertSame(1, DB::table('assit_schedules')->where('id', 9903)->count());
    }

    public function test_invalid_enum_values_are_normalized(): void
    {
        $row = $this->legacyRow(9904, 'HORARIO NORMALIZADO');
        $row['frecuency'] = 'DIARIA';
        $row['status'] = 'ACTIVO';

        app(LegacyScheduleImporter::class)->import(collect([$row]));

        $this->assertDatabaseHas('assit_schedules', [
            'id' => 9904,
            'frecuency' => 'SEMANAL',
            'status' => 'true',
        ]);
    }
}
