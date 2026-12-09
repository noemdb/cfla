<?php

namespace App\Console\Commands;

use App\Services\Planning\PevaluacionReplicateService;
use Illuminate\Console\Command;

/**
 * Replica la carga académica (pevaluacions) de un momento/lapso origen a un
 * momento/lapso destino (por defecto Momento 1 → Momento 2).
 *
 * Es idempotente por clave compuesta (lapso_id, seccion_id, pensum_id, grupo_estable_id).
 * Comparte la lógica con el asistente modal de `/app/planning/pevaluacions`.
 *
 * Uso:
 *   php8.2 artisan pevaluacion:replicate --dry-run
 *   php8.2 artisan pevaluacion:replicate --from-lapso=1 --to-lapso=2 --force
 *   php8.2 artisan pevaluacion:replicate --from-lapso=1 --to-lapso=2 --pestudio=2 --on-conflict=update_profesor --dry-run
 */
class PevaluacionReplicate extends Command
{
    protected $signature = 'pevaluacion:replicate
                          {--from-lapso=1 : ID del momento/lapso origen (por defecto 1)}
                          {--to-lapso=2 : ID del momento/lapso destino (por defecto 2)}
                          {--pestudio= : Filtrar por ID de Plan de Estudio}
                          {--grado= : Filtrar por ID de Grado/Año}
                          {--seccion= : Filtrar por ID de Sección}
                          {--profesor= : Filtrar por ID de Profesor}
                          {--all-modules : Incluir planes de estudio fuera del módulo de planificación}
                          {--include-inactive-pensums : Incluir pensums inactivos o nulos}
                          {--include-inactive-chain : Incluir profesores, secciones, grados o planes inactivos}
                          {--copy-descriptions : Copiar objetivo, descripción, observaciones y categoría}
                          {--on-conflict=skip : Política ante duplicados en destino (skip|update_profesor)}
                          {--dry-run : Mostrar vista previa sin persistir cambios}
                          {--force : Ejecutar sin solicitar confirmación}';

    protected $description = 'Replica la carga académica (pevaluacions) del Momento 1 al Momento 2 (o entre lapsos configurables)';

    public function handle(PevaluacionReplicateService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $options = [
            'from_lapso_id' => (int) $this->option('from-lapso'),
            'to_lapso_id' => (int) $this->option('to-lapso'),
            'pestudio_id' => $this->option('pestudio'),
            'grado_id' => $this->option('grado'),
            'seccion_id' => $this->option('seccion'),
            'profesor_id' => $this->option('profesor'),
            'only_planning_module' => ! (bool) $this->option('all-modules'),
            'only_active_pensum' => ! (bool) $this->option('include-inactive-pensums'),
            'only_active_chain' => ! (bool) $this->option('include-inactive-chain'),
            'copy_descriptions' => (bool) $this->option('copy-descriptions'),
            'on_conflict' => (string) $this->option('on-conflict'),
        ];

        try {
            $preview = $service->preview($options);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $fromLapso = $preview['fromLapso'];
        $toLapso = $preview['toLapso'];

        $this->info('=== Réplica de Carga Académica ===');
        $this->line("Origen  : #{$fromLapso->id} — {$fromLapso->full_name}");
        $this->line("Destino : #{$toLapso->id} — {$toLapso->full_name}");
        $this->line("Política de conflicto : {$preview['options']['on_conflict']}");
        $this->line('Copiar descripciones  : '.($preview['options']['copy_descriptions'] ? 'Sí' : 'No'));
        $this->newLine();

        $this->table(
            ['Métrica', 'Cantidad'],
            [
                ['Cargas en origen (filtradas)', $preview['totalSource']],
                ['A crear en destino', $preview['toCreate']->count()],
                ['A actualizar docente en destino', $preview['toUpdate']->count()],
                ['Omitidas (ya existen)', $preview['skipped']->count()],
            ]
        );

        if (! empty($preview['byPestudio'])) {
            $this->newLine();
            $this->table(
                ['Plan de Estudio', 'Crear', 'Actualizar', 'Omitir'],
                array_map(fn (array $row) => [
                    $row['name'],
                    $row['to_create'],
                    $row['to_update'],
                    $row['skipped'],
                ], $preview['byPestudio'])
            );
        }

        if ($preview['toCreate']->isEmpty() && $preview['toUpdate']->isEmpty()) {
            $this->warn('No hay cargas pendientes por replicar o actualizar.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->newLine();
            $this->warn('MODO DRY-RUN — no se escribirá nada.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('¿Ejecutar la réplica de carga académica en el destino?', false)) {
            $this->info('Abortado.');

            return self::SUCCESS;
        }

        $result = $service->replicate($options);

        $this->newLine();
        $this->info('Réplica completada correctamente.');
        $this->table(
            ['Resultado', 'Cantidad'],
            [
                ['Creadas', $result['created']],
                ['Docente actualizado', $result['updated']],
                ['Omitidas', $result['skipped']],
            ]
        );

        return self::SUCCESS;
    }
}
