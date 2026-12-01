<?php

namespace App\Console\Commands;

use App\Services\Attendance\LegacyScheduleImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLAN-ASISTENCIA-001: importa SOLO assit_schedules desde s2526.
 *
 * Uso:
 *   php8.2 artisan attendance:import-schedules-from-legacy --dry-run
 *   php8.2 artisan attendance:import-schedules-from-legacy
 */
class ImportLegacySchedules extends Command
{
    protected $signature = 'attendance:import-schedules-from-legacy
                            {--connection=s2526 : Conexión legacy de origen}
                            {--target=mysql : Conexión de destino}
                            {--dry-run : Solo muestra lo que se importaría}';

    protected $description = 'Importa los horarios legacy (assit_schedules) conservando sus IDs';

    public function handle(LegacyScheduleImporter $importer): int
    {
        $source = (string) $this->option('connection');
        $target = (string) $this->option('target');

        if (! Schema::connection($source)->hasTable('assit_schedules')) {
            $this->error("La tabla assit_schedules no existe en la conexión [{$source}].");

            return self::FAILURE;
        }

        $rows = DB::connection($source)->table('assit_schedules')->orderBy('id')->get();
        $existing = DB::connection($target)->table('assit_schedules')->pluck('id')->all();

        $this->info(sprintf('Origen [%s]: %d horarios. Destino [%s]: %d horarios.', $source, $rows->count(), $target, count($existing)));

        if ($this->option('dry-run')) {
            foreach ($rows as $row) {
                $this->line(sprintf(
                    '  %s %3d | %-60s | %s',
                    in_array($row->id, $existing) ? 'UPDATE' : 'INSERT',
                    $row->id,
                    $row->name,
                    $row->status
                ));
            }
            $this->comment('Dry-run: no se escribió nada.');

            return self::SUCCESS;
        }

        $result = $importer->import($rows, $target);

        $this->info(sprintf(
            'Importación completada: %d insertados, %d actualizados, %d totales.',
            $result['inserted'],
            $result['updated'],
            $rows->count()
        ));

        return self::SUCCESS;
    }
}
