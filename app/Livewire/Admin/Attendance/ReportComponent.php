<?php

namespace App\Livewire\Admin\Attendance;

use App\Models\app\Entity\AssitSchedule;
use App\Models\sys\Cargo;
use App\Models\User;
use App\Services\Attendance\AttendanceQueries;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * PLAN-ASISTENCIA-001 · Fase 4 (paridad de formato con el legado).
 *
 * Tres formatos en una sola pantalla:
 *  - grupal: una tarjeta por fecha con columnas UNIDAD OPERATIVA / NOMBRE /
 *    CÉDULA / CARGO / ENTRADA-SALIDA;
 *  - personal: una fila por día con fecha y nombre del día;
 *  - impresión: abre el PDF matricial con los mismos filtros.
 *
 * Se conservan las correcciones frente al legado: emparejamiento por in_out,
 * marcaciones impares visibles como --:-- y manejo seguro de días sin datos.
 */
class ReportComponent extends Component
{
    public string $finicial = '';

    public string $ffinal = '';

    public ?int $cargo_id = null;

    public ?int $assit_schedule_id = null;

    public string $area = '';

    public ?int $user_id = null;

    public string $mode = 'group';

    public bool $searched = false;

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    /** @var array<int, array<string, mixed>> */
    public array $personalRows = [];

    /** @var array<int, array<string, mixed>> */
    public array $absent = [];

    /** @var array<int, array<string, mixed>> */
    public array $notes = [];

    public function mount(): void
    {
        Gate::authorize('manage-attendance');
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function updating($property): void
    {
        if (in_array($property, ['finicial', 'ffinal', 'cargo_id', 'assit_schedule_id', 'user_id', 'mode'], true)) {
            $this->reset(['rows', 'personalRows', 'absent', 'notes', 'searched']);
        }
    }

    public function search(): void
    {
        $this->validate([
            'finicial' => 'required|date',
            'ffinal' => 'required|date|after_or_equal:finicial',
        ]);

        $queries = app(AttendanceQueries::class);
        $dates = $queries->dates($this->finicial, $this->ffinal);
        $this->searched = true;
        $this->rows = [];
        $this->personalRows = [];
        $this->absent = [];
        $this->notes = [];

        if ($this->mode === 'personal' && $this->user_id) {
            $worker = User::findOrFail($this->user_id);

            foreach ($dates as $date) {
                $key = $date->format('Y-m-d');
                $this->personalRows[] = [
                    'worker' => $worker,
                    'date' => $key,
                    'day' => $date->translatedFormat('l'),
                    'pairs' => $queries->pairMarks($queries->personal($worker->id, $key, $key)),
                ];
            }

            $this->notes = $queries->notes([$worker->id], $this->finicial, $this->ffinal)
                ->get($worker->id, collect())
                ->all();

            return;
        }

        foreach ($dates as $date) {
            $day = $date->format('Y-m-d');
            $workers = $queries->formatForDate(
                $day,
                $this->cargo_id,
                $this->assit_schedule_id,
                $this->area ?: null
            );

            $this->rows[] = [
                'date' => $date,
                'workers' => $workers->map(fn (User $item) => [
                    'worker' => $item,
                    'pairs' => $queries->pairMarks($item->relationLoaded('dayMarks') ? $item->dayMarks : collect()),
                ])->all(),
            ];
        }

        $workerIds = $queries->grouped(
            $this->finicial,
            $this->ffinal,
            $this->cargo_id,
            $this->assit_schedule_id,
            $this->area ?: null
        )->pluck('id')->all();

        $this->absent = $queries
            ->absent($this->finicial, $this->ffinal, $this->cargo_id, $this->assit_schedule_id, $this->area ?: null)
            ->map(fn (User $worker) => [
                'id' => $worker->id,
                'name' => $worker->fullname,
                'work_id' => $worker->work_id,
            ])
            ->all();

        $this->notes = $queries->notes($workerIds, $this->finicial, $this->ffinal)->flatten(1)->all();
    }

    /** Mismos filtros que el listado, para abrir el PDF en otra pestaña. */
    public function printUrl(): string
    {
        return route('admon.attendance.report.pdf', array_filter([
            'finicial' => $this->finicial,
            'ffinal' => $this->ffinal,
            'cargo_id' => $this->cargo_id,
            'assit_schedule_id' => $this->assit_schedule_id,
            'area' => $this->area ?: null,
        ]));
    }

    public function exportCsv()
    {
        $lines = [];

        if ($this->mode === 'personal') {
            $lines[] = ['N', 'NOMBRE', 'CEDULA', 'CARGO', 'FECHA', 'ENTRADA', 'SALIDA'];
            foreach ($this->personalRows as $row) {
                foreach ($row['pairs'] as $pair) {
                    $lines[] = [
                        $row['worker']->username,
                        $row['worker']->fullname,
                        $row['worker']->number_id,
                        $row['worker']->cargo_name,
                        $row['date'],
                        $pair['in']->time ?? '--:--',
                        $pair['out']->time ?? '--:--',
                    ];
                }
            }
        } else {
            $lines[] = ['N', 'UNIDAD OPERATIVA', 'NOMBRE', 'CEDULA', 'CARGO', 'ENTRADA', 'SALIDA'];
            foreach ($this->rows as $card) {
                foreach ($card['workers'] as $row) {
                    foreach ($row['pairs'] as $pair) {
                        $lines[] = [
                            $card['date']->format('d-m-Y'),
                            $row['worker']->area,
                            $row['worker']->fullname,
                            $row['worker']->number_id,
                            $row['worker']->cargo_name,
                            $pair['in']->time ?? '--:--',
                            $pair['out']->time ?? '--:--',
                        ];
                    }
                }
            }
        }

        $csv = "\xEF\xBB\xBF".implode("\n", array_map(
            fn (array $row) => implode(',', array_map(
                fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
                $row
            )),
            $lines
        ));

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            'asistencia_'.$this->finicial.'_'.$this->ffinal.'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function render()
    {
        return view('livewire.admin.attendance.report-component', [
            'cargos' => Cargo::options(),
            'schedules' => AssitSchedule::options(),
            'workers' => User::query()
                ->whereNotNull('work_id')
                ->orderBy('username')
                ->limit(500)
                ->pluck('username', 'id'),
            'printUrl' => $this->printUrl(),
        ]);
    }
}
