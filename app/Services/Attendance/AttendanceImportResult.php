<?php

namespace App\Services\Attendance;

use Illuminate\Support\Collection;

/**
 * PLAN-ASISTENCIA-001 · Fase 2. Resultado explicable de un lote.
 */
final class AttendanceImportResult
{
    /**
     * @param  Collection<int, AttendanceCsvRow>  $accepted
     * @param  Collection<int, AttendanceCsvRow>  $rejected
     * @param  Collection<int, AttendanceCsvRow>  $duplicates
     */
    public function __construct(
        public Collection $accepted,
        public Collection $rejected,
        public Collection $duplicates,
        public int $inserted = 0,
    ) {
    }

    public function totalRows(): int
    {
        return $this->accepted->count() + $this->rejected->count() + $this->duplicates->count();
    }
}
