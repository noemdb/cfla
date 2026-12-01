<?php

namespace App\Services\Attendance;

use App\Models\app\Entity\AssitAttendance;
use App\Models\app\Entity\AttendanceNote;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * PLAN-ASISTENCIA-001 · Fase 4.
 *
 * Consultas compartidas por pantallas, PDF y exportaciones. Sustituye al trait
 * legacy de consultas ambiguas (D19–D23): columnas explícitas, orden
 * determinista, una sola definición de trabajador hábil y emparejamiento por
 * el campo `in_out`, nunca por chunk(2).
 */
final class AttendanceQueries
{
    public function personal(int $userId, string $finicial, string $ffinal): Collection
    {
        return AssitAttendance::query()
            ->where('user_id', $userId)
            ->whereBetween('date', [$finicial, $ffinal])
            ->orderBy('event_at')
            ->get();
    }

    /**
     * Trabajadores hábiles con sus marcaciones en el rango, en una sola pasada.
     */
    public function grouped(
        string $finicial,
        string $ffinal,
        ?int $cargoId = null,
        ?int $scheduleId = null,
        ?string $area = null
    ): Collection {
        $workers = $this->eligibleWorkers($cargoId, $scheduleId, $area);

        $marks = AssitAttendance::query()
            ->whereBetween('date', [$finicial, $ffinal])
            ->orderBy('event_at')
            ->get()
            ->groupBy(fn (AssitAttendance $mark) => (string) $mark->work_id);

        return $workers->map(function (User $worker) use ($marks): User {
            $worker->setRelation('marks', $marks->get((string) $worker->work_id, collect()));

            return $worker;
        });
    }

    /**
     * "Sin marcación en el rango": no se declara ausencia automáticamente.
     */
    public function absent(
        string $finicial,
        string $ffinal,
        ?int $cargoId = null,
        ?int $scheduleId = null,
        ?string $area = null
    ): Collection {
        $withMarks = AssitAttendance::query()
            ->whereBetween('date', [$finicial, $ffinal])
            ->pluck('work_id')
            ->map(fn ($value) => (string) $value)
            ->unique()
            ->all();

        return $this->eligibleWorkers($cargoId, $scheduleId, $area)
            ->filter(fn (User $worker) => ! in_array((string) $worker->work_id, $withMarks, true));
    }

    /**
     * Rango de fechas determinista, equivalente a date_range() del legado.
     *
     * @return Collection<int, Carbon>
     */
    public function dates(string $finicial, string $ffinal): Collection
    {
        return collect(CarbonPeriod::create($finicial, '1 day', $ffinal)->toArray());
    }

    /**
     * Formato grupal por fecha: un trabajador por fila con sus marcaciones
     * del día. Equivalente a getWorkersCargoSchedule() + getAssitAttendances().
     */
    public function formatForDate(
        string $date,
        ?int $cargoId = null,
        ?int $scheduleId = null,
        ?string $area = null
    ): Collection {
        $marks = AssitAttendance::query()
            ->whereDate('date', $date)
            ->orderBy('event_at')
            ->get()
            ->groupBy(fn (AssitAttendance $mark) => (int) $mark->user_id);

        return $this->eligibleWorkers($cargoId, $scheduleId, $area)
            ->map(function (User $worker) use ($marks): User {
                $worker->setRelation('dayMarks', $marks->get($worker->id, collect()));

                return $worker;
            });
    }

    /**
     * Matriz para el PDF: trabajadores con todas sus marcaciones del rango,
     * indexadas por trabajador + fecha.
     */
    public function matrix(
        string $finicial,
        string $ffinal,
        ?int $cargoId = null,
        ?int $scheduleId = null,
        ?string $area = null
    ): Collection {
        $marks = AssitAttendance::query()
            ->whereBetween('date', [$finicial, $ffinal])
            ->orderBy('event_at')
            ->get()
            ->groupBy(fn (AssitAttendance $mark) => $mark->user_id.'|'.$mark->date->format('Y-m-d'));

        return $this->eligibleWorkers($cargoId, $scheduleId, $area)
            ->map(function (User $worker) use ($marks): User {
                $worker->setRelation('markMatrix', $marks);

                return $worker;
            });
    }

    /**
     * Notas informativas del rango, agrupadas por trabajador (Fase 5).
     * No alteran marcaciones ni conteos.
     *
     * @param  array<int, int>  $userIds
     */
    public function notes(array $userIds, string $finicial, string $ffinal): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return AttendanceNote::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$finicial, $ffinal])
            ->orderBy('date')
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Entrada y salida del día para la columna H.ENT / H.SAL del PDF.
     * Equivale al legado: primer timestamp y último timestamp distinto.
     *
     * @param  Collection<int, AssitAttendance>  $marks
     * @return array{in: ?AssitAttendance, out: ?AssitAttendance}
     */
    public function firstAndLast(Collection $marks): array
    {
        $sorted = $marks->sortBy('event_at')->values();
        $first = $sorted->first();

        if (! $first) {
            return ['in' => null, 'out' => null];
        }

        $last = $sorted
            ->filter(fn (AssitAttendance $mark) => $mark->event_at->toDateTimeString() !== $first->event_at->toDateTimeString())
            ->last();

        return ['in' => $first, 'out' => $last ?: null];
    }

    /**
     * @param  Collection<int, AssitAttendance>  $marks
     * @return array<int, array{in: ?AssitAttendance, out: ?AssitAttendance}>
     */
    public function pairMarks(Collection $marks): array
    {
        $sorted = $marks->sortBy('event_at')->values();

        // El reloj biométrico envía TODAS las marcaciones con in_out = IN.
        // En ese caso se infiere la salida por orden cronológico (entrada,
        // salida, entrada, salida...), como hacía el formato legacy.
        $hasExplicitOut = $sorted->contains(
            fn (AssitAttendance $mark) => strtoupper(trim((string) $mark->in_out)) === 'OUT'
        );

        if (! $hasExplicitOut) {
            return $this->pairByPosition($sorted);
        }

        $pairs = [];
        $pending = null;

        foreach ($sorted as $mark) {
            $isEntry = strtoupper(trim((string) $mark->in_out)) !== 'OUT';

            if ($isEntry) {
                if ($pending !== null) {
                    $pairs[] = ['in' => $pending, 'out' => null];
                }
                $pending = $mark;

                continue;
            }

            if ($pending !== null) {
                $pairs[] = ['in' => $pending, 'out' => $mark];
                $pending = null;

                continue;
            }

            $pairs[] = ['in' => null, 'out' => $mark];
        }

        if ($pending !== null) {
            $pairs[] = ['in' => $pending, 'out' => null];
        }

        return $pairs;
    }

    /**
     * @param  Collection<int, AssitAttendance>  $sorted
     * @return array<int, array{in: ?AssitAttendance, out: ?AssitAttendance}>
     */
    private function pairByPosition(Collection $sorted): array
    {
        $pairs = [];
        $pending = null;

        foreach ($sorted as $mark) {
            if ($pending === null) {
                $pending = $mark;

                continue;
            }

            $pairs[] = ['in' => $pending, 'out' => $mark];
            $pending = null;
        }

        if ($pending !== null) {
            $pairs[] = ['in' => $pending, 'out' => null];
        }

        return $pairs;
    }

    private function eligibleWorkers(?int $cargoId, ?int $scheduleId, ?string $area): Collection
    {
        $today = Carbon::today()->toDateString();

        return User::query()
            ->join('rols', 'users.id', '=', 'rols.user_id')
            ->leftJoin('cargos', 'cargos.id', '=', 'rols.cargo_id')
            ->where('rols.status_schedule', true)
            ->where('rols.group', 'imployeds')
            ->whereDate('rols.finicial', '<=', $today)
            ->whereDate('rols.ffinal', '>=', $today)
            ->whereNotNull('users.work_id')
            ->when($cargoId, fn ($query) => $query->where('rols.cargo_id', $cargoId))
            ->when($scheduleId, fn ($query) => $query->where('rols.assit_schedule_id', $scheduleId))
            ->when($area, fn ($query) => $query->where('rols.area', $area))
            ->select('users.*', 'rols.id as rol_id', 'rols.cargo_id', 'rols.area', 'cargos.name as cargo_name')
            ->orderBy('rols.area')
            ->orderBy('users.worker_order')
            ->orderBy('users.work_id')
            ->get();
    }
}
