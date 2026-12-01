<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Http\Controllers\Controller;
use App\Models\app\Entity\Autoridad;
use App\Models\app\Entity\Institucion;
use App\Models\app\Entity\AssitSchedule;
use App\Models\app\Entity\Pescolar;
use App\Models\sys\Cargo;
use App\Services\Attendance\AttendanceQueries;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * PLAN-ASISTENCIA-001 · Fase 4 (paridad de formato con el legado).
 *
 * PDF matricial: días en columnas, trabajador por fila, celdas H.ENT/H.SAL,
 * sección "Ausentes" y notas informativas. Dompdf 3.1 genera el archivo real.
 */
class AttendanceReportController extends Controller
{
    public function pdf(Request $request)
    {
        $this->authorize('manage-attendance');

        $data = $request->validate([
            'finicial' => 'required|date',
            'ffinal' => 'required|date|after_or_equal:finicial',
            'area' => 'nullable|string|max:191',
            'cargo_id' => 'nullable|integer',
            'assit_schedule_id' => 'nullable|integer',
        ]);

        $queries = app(AttendanceQueries::class);
        $dates = $queries->dates($data['finicial'], $data['ffinal']);

        $workers = $queries->matrix(
            $data['finicial'],
            $data['ffinal'],
            $data['cargo_id'] ?? null,
            $data['assit_schedule_id'] ?? null,
            $data['area'] ?? null
        );

        $matrix = $workers->map(function ($worker) use ($queries, $dates): array {
            $byDate = [];

            foreach ($dates as $date) {
                $key = $date->format('Y-m-d');
                $marks = $worker->relationLoaded('markMatrix')
                    ? $worker->markMatrix->get($worker->id.'|'.$key, collect())
                    : collect();
                $entryExit = $queries->firstAndLast($marks);

                $byDate[$key] = [
                    'in' => $entryExit['in']?->time ?? '',
                    'out' => $entryExit['out']?->time ?? '',
                ];
            }

            return ['worker' => $worker, 'byDate' => $byDate];
        })->all();

        $absent = $queries->absent(
            $data['finicial'],
            $data['ffinal'],
            $data['cargo_id'] ?? null,
            $data['assit_schedule_id'] ?? null,
            $data['area'] ?? null
        )->all();

        $notes = $queries->notes($workers->pluck('id')->all(), $data['finicial'], $data['ffinal'])
            ->flatten(1)
            ->all();

        $pdf = Pdf::loadView('admin.attendance.pdf', [
            'rows' => $matrix,
            'dates' => $dates,
            'absent' => $absent,
            'notes' => $notes,
            'finicial' => $data['finicial'],
            'ffinal' => $data['ffinal'],
            'cargo' => ! empty($data['cargo_id']) ? Cargo::find($data['cargo_id']) : null,
            'schedule' => ! empty($data['assit_schedule_id']) ? AssitSchedule::find($data['assit_schedule_id']) : null,
            'institucion' => Institucion::first(),
            'pescolar' => Pescolar::orderByDesc('id')->first(),
            'autoridad' => Autoridad::query()
                ->where(function ($q): void {
                    $q->where('position', 'like', '%ADMINISTRAD%')
                        ->orWhere('position', 'like', '%DIRECTOR%');
                })
                ->orderByDesc('id')
                ->first(),
        ])->setPaper('letter', 'landscape');

        return $pdf->stream(sprintf(
            'formato_de_asistencia_%s_%s.pdf',
            $data['finicial'],
            $data['ffinal']
        ));
    }
}
