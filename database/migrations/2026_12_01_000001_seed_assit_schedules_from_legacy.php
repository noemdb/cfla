<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001 · Catálogo de horarios legacy (solo assit_schedules).
 *
 * Inserta los 18 horarios del sistema s2526 conservando sus IDs: los roles de
 * s2627 ya referencian esos valores en rols.assit_schedule_id.
 *
 * - Datos incrustados: no depende de que la conexión s2526 esté disponible.
 * - Upsert por ID: reejecutarla no duplica ni rompe relaciones.
 * - No elimina registros ni toca otras tablas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assit_schedules')) {
            return;
        }

        DB::table('assit_schedules')->upsert($this->schedules(), ['id'], [
            'name',
            'number_turn',
            'description',
            'observations',
            'frecuency',
            'status',
            'updated_at',
        ]);
    }

    public function down(): void
    {
        // No se reversa: los horarios pueden estar referenciados por rols.
        // La reversión, si se requiere, debe ser explícita y confirmada.
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function schedules(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'ASEADOR(A)',
                'number_turn' => 4,
                'description' => 'Horario de trabajo del personal ASEADOR(A) de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:00',
            ],
            [
                'id' => 2,
                'name' => 'CHOFER',
                'number_turn' => 1,
                'description' => 'Horario de trabajo del personal CHOFER(A) de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:08',
            ],
            [
                'id' => 3,
                'name' => 'ADMINISTRATIVO',
                'number_turn' => 1,
                'description' => 'Horario de trabajo del personal ADMINISTRATIVO de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:16',
            ],
            [
                'id' => 4,
                'name' => 'DOCENTE DE AULA',
                'number_turn' => 1,
                'description' => 'Horario de trabajo del personal DOCENTE DE AULA de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:26',
            ],
            [
                'id' => 5,
                'name' => 'DOCENTE POR HORA',
                'number_turn' => 1,
                'description' => 'Horario de trabajo del personal DOCENTE POR HORA de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:34',
            ],
            [
                'id' => 6,
                'name' => 'VIGILANTE',
                'number_turn' => 4,
                'description' => 'Horario de trabajo del personal VIGILANTE de la institución.',
                'observations' => null,
                'frecuency' => 'QUINCENAL',
                'status' => 'false',
                'created_at' => null,
                'updated_at' => '2025-04-07 08:11:46',
            ],
            [
                'id' => 7,
                'name' => 'BIENESTAR ESTUDIANTIL',
                'number_turn' => 1,
                'description' => 'BIENESTAR ESTUDIANTIL',
                'observations' => 'BIENESTAR ESTUDIANTIL',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2023-02-06 09:32:58',
                'updated_at' => '2023-02-06 09:32:58',
            ],
            [
                'id' => 8,
                'name' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 2DA ETAPA',
                'number_turn' => 1,
                'description' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 2DA ETAPA',
                'observations' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 2DA ETAPA',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:26:31',
                'updated_at' => '2025-04-03 16:26:31',
            ],
            [
                'id' => 9,
                'name' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 1RA ETAPA',
                'number_turn' => 1,
                'description' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 1RA ETAPA',
                'observations' => 'PERSONAL DOCENTE DE EDUCACIÓN PRIMARIA 1RA ETAPA',
                'frecuency' => 'QUINCENAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:33:04',
                'updated_at' => '2025-04-03 16:33:04',
            ],
            [
                'id' => 10,
                'name' => 'DIRECCION Y COORDINACIONES ACADEMICAS',
                'number_turn' => 1,
                'description' => 'DIRECCION Y COORDINACIONES ACADEMICAS',
                'observations' => 'DIRECCION Y COORDINACIONES ACADEMICAS',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:33:32',
                'updated_at' => '2025-04-03 16:33:32',
            ],
            [
                'id' => 11,
                'name' => 'JEFATURAS',
                'number_turn' => 1,
                'description' => 'JEFATURAS',
                'observations' => 'JEFATURAS',
                'frecuency' => 'SEMANAL',
                'status' => 'false',
                'created_at' => '2025-04-03 16:33:59',
                'updated_at' => '2025-04-07 08:10:51',
            ],
            [
                'id' => 12,
                'name' => 'PERSONAL DE MANTENIMIENTO',
                'number_turn' => 1,
                'description' => 'PERSONAL DE MANTENIMIENTO',
                'observations' => 'PERSONAL DE MANTENIMIENTO',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:34:27',
                'updated_at' => '2025-04-03 16:34:27',
            ],
            [
                'id' => 13,
                'name' => 'PERSONAL ADMINISTRATIVO',
                'number_turn' => 1,
                'description' => 'PERSONAL ADMINISTRATIVO',
                'observations' => 'PERSONAL ADMINISTRATIVO',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:34:58',
                'updated_at' => '2025-04-03 16:34:58',
            ],
            [
                'id' => 14,
                'name' => 'PERSONAL DOCENTE DE EDUCACION MEDIA GENERAL',
                'number_turn' => 1,
                'description' => 'PERSONAL DOCENTE DE EDUCACION MEDIA GENERAL',
                'observations' => 'PERSONAL DOCENTE DE EDUCACION MEDIA GENERAL',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:35:21',
                'updated_at' => '2025-04-03 16:35:21',
            ],
            [
                'id' => 15,
                'name' => 'PERSONAL DIRECTIVO Y RELIGIOSO',
                'number_turn' => 1,
                'description' => 'PERSONAL DIRECTIVO Y RELIGIOSO',
                'observations' => 'PERSONAL DIRECTIVO Y RELIGIOSO',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:36:59',
                'updated_at' => '2025-04-03 16:36:59',
            ],
            [
                'id' => 16,
                'name' => 'DOCENTES DE INGLES',
                'number_turn' => 1,
                'description' => 'DOCENTES DE INGLES',
                'observations' => 'DOCENTES DE INGLES',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-03 16:37:34',
                'updated_at' => '2025-04-03 16:37:34',
            ],
            [
                'id' => 17,
                'name' => 'VIGILANTES',
                'number_turn' => 1,
                'description' => 'Horario de trabajo del personal VIGILANTE de la institución.',
                'observations' => 'VIGILANTES',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-04-22 07:11:17',
                'updated_at' => '2025-04-22 07:15:54',
            ],
            [
                'id' => 18,
                'name' => 'ESPECIALISTAS',
                'number_turn' => 4,
                'description' => 'DOCENTES ESPECIALISTAS',
                'observations' => 'DOCENTES ESPECIALISTAS',
                'frecuency' => 'SEMANAL',
                'status' => 'true',
                'created_at' => '2025-11-03 15:36:42',
                'updated_at' => '2025-11-03 15:36:42',
            ],
        ];
    }
};
