<?php

namespace App\Services\Attendance;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PLAN-ASISTENCIA-001 · importación de catálogos legacy.
 *
 * Copia horarios desde la conexión s2526 a la BD actual conservando los IDs:
 * los roles de s2627 ya referencian esos IDs (1..18). Es idempotente (upsert)
 * y nunca elimina registros.
 */
final class LegacyScheduleImporter
{
    private const COLUMNS = [
        'id', 'name', 'number_turn', 'description', 'observations',
        'frecuency', 'status', 'created_at', 'updated_at',
    ];

    /**
     * @param  Collection<int, object|array<string, mixed>>  $rows
     * @return array{inserted: int, updated: int}
     */
    public function import(Collection $rows, string $connection = 'mysql'): array
    {
        $existing = DB::connection($connection)->table('assit_schedules')->pluck('id')->all();

        $payload = $rows->map(function ($row): array {
            $values = is_array($row) ? $row : (array) $row;
            $now = now()->format('Y-m-d H:i:s');

            return [
                'id' => (int) $values['id'],
                'name' => (string) $values['name'],
                'number_turn' => (int) $values['number_turn'],
                'description' => (string) ($values['description'] ?? ''),
                'observations' => $values['observations'] ?? null,
                'frecuency' => in_array($values['frecuency'] ?? null, ['SEMANAL', 'QUINCENAL', 'MENSUAL'], true)
                    ? $values['frecuency']
                    : 'SEMANAL',
                'status' => ($values['status'] ?? 'true') === 'false' ? 'false' : 'true',
                'created_at' => $this->timestamp($values['created_at'] ?? null) ?? $now,
                'updated_at' => $this->timestamp($values['updated_at'] ?? null) ?? $now,
            ];
        })->all();

        if ($payload === []) {
            return ['inserted' => 0, 'updated' => 0];
        }

        DB::connection($connection)->table('assit_schedules')->upsert(
            $payload,
            ['id'],
            ['name', 'number_turn', 'description', 'observations', 'frecuency', 'status', 'updated_at']
        );

        $ids = array_column($payload, 'id');

        return [
            'inserted' => count(array_diff($ids, $existing)),
            'updated' => count(array_intersect($ids, $existing)),
        ];
    }

    private function timestamp(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
