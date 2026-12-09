<?php

namespace App\Services\Planning;

use App\Models\app\Academy\Lapso;
use App\Models\app\Academy\Pevaluacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lógica compartida para replicar la carga académica (pevaluacions) de un
 * momento/lapso origen (por defecto Lapso 1) a un momento/lapso destino
 * (por defecto Lapso 2).
 *
 * Usada por el comando `pevaluacion:replicate` y por el asistente modal en
 * `/app/planning/pevaluacions`. La carga origen nunca se modifica.
 */
class PevaluacionReplicateService
{
    public const CONFLICT_SKIP = 'skip';

    public const CONFLICT_UPDATE_PROFESOR = 'update_profesor';

    /**
     * Normaliza y aplica valores por defecto a las opciones de réplica.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function normalizeOptions(array $options): array
    {
        $onConflict = (string) ($options['on_conflict'] ?? self::CONFLICT_SKIP);
        if (! in_array($onConflict, [self::CONFLICT_SKIP, self::CONFLICT_UPDATE_PROFESOR], true)) {
            throw new \InvalidArgumentException(
                "Política de conflicto inválida: {$onConflict}. Usa 'skip' o 'update_profesor'."
            );
        }

        $selectedIds = null;
        if (array_key_exists('selected_ids', $options) && is_array($options['selected_ids'])) {
            $selectedIds = array_values(array_unique(array_filter(
                array_map('intval', $options['selected_ids']),
                fn (int $id) => $id > 0
            )));
        }

        $copyAllDescriptions = (bool) ($options['copy_descriptions'] ?? false);

        return [
            'from_lapso_id' => (int) ($options['from_lapso_id'] ?? 1),
            'to_lapso_id' => (int) ($options['to_lapso_id'] ?? 2),
            'pestudio_id' => $this->nullableInt($options['pestudio_id'] ?? null),
            'grado_id' => $this->nullableInt($options['grado_id'] ?? null),
            'seccion_id' => $this->nullableInt($options['seccion_id'] ?? null),
            'profesor_id' => $this->nullableInt($options['profesor_id'] ?? null),
            'only_planning_module' => array_key_exists('only_planning_module', $options)
                ? (bool) $options['only_planning_module']
                : true,
            'only_active_pensum' => array_key_exists('only_active_pensum', $options)
                ? (bool) $options['only_active_pensum']
                : true,
            'only_active_chain' => array_key_exists('only_active_chain', $options)
                ? (bool) $options['only_active_chain']
                : true,
            'copy_descriptions' => $copyAllDescriptions,
            'copy_objetivo' => array_key_exists('copy_objetivo', $options)
                ? (bool) $options['copy_objetivo']
                : $copyAllDescriptions,
            'copy_description' => array_key_exists('copy_description', $options)
                ? (bool) $options['copy_description']
                : $copyAllDescriptions,
            'copy_observations' => array_key_exists('copy_observations', $options)
                ? (bool) $options['copy_observations']
                : $copyAllDescriptions,
            'copy_category' => array_key_exists('copy_category', $options)
                ? (bool) $options['copy_category']
                : $copyAllDescriptions,
            'on_conflict' => $onConflict,
            'selected_ids' => $selectedIds,
        ];
    }

    /**
     * Clave compuesta de unicidad de Pevaluacion dentro de un lapso:
     * (seccion_id + pensum_id + grupo_estable_id).
     */
    public function compositeKey(int $seccionId, int $pensumId, ?int $grupoEstableId): string
    {
        return implode('|', [
            $seccionId,
            $pensumId,
            $grupoEstableId !== null ? (string) $grupoEstableId : 'null',
        ]);
    }

    /**
     * Calcula la vista previa (dry-run) sin persistir cambios.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function preview(array $options = []): array
    {
        $opts = $this->normalizeOptions($options);

        [$fromLapso, $toLapso] = $this->resolveLapsos($opts['from_lapso_id'], $opts['to_lapso_id']);

        $sourceRows = $this->buildSourceQuery($opts)->get();

        // Índice de cargas ya existentes en el lapso destino (no eliminadas).
        $targetIndex = Pevaluacion::query()
            ->with('profesor')
            ->where('lapso_id', $toLapso->id)
            ->get()
            ->keyBy(fn (Pevaluacion $p) => $this->compositeKey(
                (int) $p->seccion_id,
                (int) $p->pensum_id,
                $p->grupo_estable_id !== null ? (int) $p->grupo_estable_id : null
            ));

        $toCreate = collect();
        $toUpdate = collect();
        $skipped = collect();

        foreach ($sourceRows as $source) {
            $key = $this->compositeKey(
                (int) $source->seccion_id,
                (int) $source->pensum_id,
                $source->grupo_estable_id !== null ? (int) $source->grupo_estable_id : null
            );

            /** @var Pevaluacion|null $existing */
            $existing = $targetIndex->get($key);

            if ($existing === null) {
                $toCreate->push($source);

                continue;
            }

            if (
                $opts['on_conflict'] === self::CONFLICT_UPDATE_PROFESOR
                && (int) $existing->profesor_id !== (int) $source->profesor_id
            ) {
                $toUpdate->push([
                    'source' => $source,
                    'target' => $existing,
                ]);

                continue;
            }

            $skipped->push([
                'source' => $source,
                'target' => $existing,
                'reason' => (int) $existing->profesor_id === (int) $source->profesor_id
                    ? 'Ya existe en destino'
                    : 'Ya existe en destino (otro docente, omitida)',
            ]);
        }

        // Resumen agrupado por plan de estudio para facilitar la auditoría.
        $byPestudio = $this->summarizeByPestudio($toCreate, $toUpdate, $skipped);

        return [
            'options' => $opts,
            'fromLapso' => $fromLapso,
            'toLapso' => $toLapso,
            'totalSource' => $sourceRows->count(),
            'toCreate' => $toCreate,
            'toUpdate' => $toUpdate,
            'skipped' => $skipped,
            'byPestudio' => $byPestudio,
        ];
    }

    /**
     * Ejecuta la réplica de forma transaccional e idempotente.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function replicate(array $options = []): array
    {
        $opts = $this->normalizeOptions($options);

        return DB::transaction(function () use ($opts) {
            $preview = $this->preview($opts);
            $selectedIds = $opts['selected_ids'];
            $toLapso = $preview['toLapso'];

            $createdCount = 0;
            $updatedCount = 0;
            $skippedCount = 0;
            $details = [];

            /** @var Pevaluacion $source */
            foreach ($preview['toCreate'] as $source) {
                if ($selectedIds !== null && ! in_array((int) $source->id, $selectedIds, true)) {
                    $skippedCount++;
                    $details[] = [
                        'status' => 'unselected',
                        'source_id' => $source->id,
                        'target_id' => null,
                        'label' => $this->formatLabel($source),
                        'profesor' => $source->profesor?->full_name ?? '—',
                    ];

                    continue;
                }

                $payload = [
                    'profesor_id' => $source->profesor_id,
                    'pensum_id' => $source->pensum_id,
                    'seccion_id' => $source->seccion_id,
                    'lapso_id' => $toLapso->id,
                    'grupo_estable_id' => $source->grupo_estable_id,
                    'escala_id' => $source->escala_id ?: 1,
                    'nota_type' => $source->nota_type ?: 'PROMEDIADA',
                    'status_baremo' => ($source->status_baremo !== null && $source->status_baremo !== '') ? $source->status_baremo : 'true',
                    'status_official' => (bool) $source->status_official,
                    'status_note_report' => (bool) $source->status_note_report,
                    'objetivo' => $opts['copy_objetivo'] ? $source->objetivo : null,
                    'description' => $opts['copy_description'] ? $source->description : null,
                    'observations' => $opts['copy_observations'] ? $source->observations : null,
                    'category' => $opts['copy_category'] ? $source->category : null,
                ];

                $created = Pevaluacion::create($payload);
                $createdCount++;

                $details[] = [
                    'status' => 'created',
                    'source_id' => $source->id,
                    'target_id' => $created->id,
                    'label' => $this->formatLabel($source),
                    'profesor' => $source->profesor?->full_name ?? '—',
                ];
            }

            foreach ($preview['toUpdate'] as $pair) {
                /** @var Pevaluacion $source */
                $source = $pair['source'];
                /** @var Pevaluacion $target */
                $target = $pair['target'];

                if ($selectedIds !== null && ! in_array((int) $source->id, $selectedIds, true)) {
                    $skippedCount++;
                    $details[] = [
                        'status' => 'unselected',
                        'source_id' => $source->id,
                        'target_id' => $target->id,
                        'label' => $this->formatLabel($source),
                        'profesor' => $source->profesor?->full_name ?? '—',
                    ];

                    continue;
                }

                $oldProfesor = $target->profesor?->full_name ?? '—';
                $target->update([
                    'profesor_id' => $source->profesor_id,
                ]);
                $updatedCount++;

                $details[] = [
                    'status' => 'updated',
                    'source_id' => $source->id,
                    'target_id' => $target->id,
                    'label' => $this->formatLabel($source),
                    'profesor' => $source->profesor?->full_name ?? '—',
                    'old_profesor' => $oldProfesor,
                ];
            }

            foreach ($preview['skipped'] as $item) {
                /** @var Pevaluacion $source */
                $source = $item['source'];
                /** @var Pevaluacion $target */
                $target = $item['target'];

                $skippedCount++;
                $details[] = [
                    'status' => 'skipped',
                    'source_id' => $source->id,
                    'target_id' => $target->id,
                    'label' => $this->formatLabel($source),
                    'profesor' => $source->profesor?->full_name ?? '—',
                    'reason' => $item['reason'],
                ];
            }

            return [
                'fromLapso' => $preview['fromLapso'],
                'toLapso' => $toLapso,
                'totalSource' => $preview['totalSource'],
                'created' => $createdCount,
                'updated' => $updatedCount,
                'skipped' => $skippedCount,
                'details' => $details,
            ];
        });
    }

    /**
     * Etiqueta legible para una Pevaluacion (usada en CLI y wizard).
     */
    public function formatLabel(Pevaluacion $pevaluacion): string
    {
        $asig = $pevaluacion->pensum?->asignatura?->name ?? 'Sin asignatura';
        $grado = $pevaluacion->seccion?->grado?->name ?? $pevaluacion->pensum?->grado?->name ?? '';
        $seccion = $pevaluacion->seccion?->name ?? '?';
        $ge = $pevaluacion->grupoEstable?->name;

        $parts = array_filter([$asig, trim("{$grado} {$seccion}")]);
        $base = implode(' · ', $parts);

        return $ge ? "{$base} [{$ge}]" : $base;
    }

    /**
     * @return array{0: Lapso, 1: Lapso}
     */
    private function resolveLapsos(int $fromLapsoId, int $toLapsoId): array
    {
        if ($fromLapsoId <= 0 || $toLapsoId <= 0) {
            throw new \InvalidArgumentException('Debes indicar tanto el momento origen como el momento destino.');
        }

        if ($fromLapsoId === $toLapsoId) {
            throw new \InvalidArgumentException('El momento origen y el momento destino no pueden ser el mismo.');
        }

        $fromLapso = Lapso::find($fromLapsoId);
        if (! $fromLapso) {
            throw new \InvalidArgumentException("Momento origen #{$fromLapsoId} no encontrado.");
        }

        $toLapso = Lapso::find($toLapsoId);
        if (! $toLapso) {
            throw new \InvalidArgumentException("Momento destino #{$toLapsoId} no encontrado.");
        }

        return [$fromLapso, $toLapso];
    }

    /**
     * Construye el query de cargas origen aplicando todos los filtros configurados.
     *
     * @param  array<string, mixed>  $opts
     */
    private function buildSourceQuery(array $opts): Builder
    {
        $query = Pevaluacion::query()
            ->with([
                'profesor',
                'lapso',
                'seccion.grado',
                'pensum.asignatura',
                'pensum.pestudio',
                'pensum.grado',
                'grupoEstable',
                'escala',
            ])
            ->where('pevaluacions.lapso_id', $opts['from_lapso_id']);

        if ($opts['only_planning_module']) {
            $query->withPlanningModule();
        }

        if ($opts['only_active_pensum']) {
            $query->withActivePensum();
        }

        if ($opts['only_active_chain']) {
            $query
                ->whereHas('profesor', fn ($q) => $q->where('status_active', 'true'))
                ->whereHas('seccion', fn ($q) => $q->where('status_active', 'true'))
                ->whereHas('seccion.grado', fn ($q) => $q->where('status_active', 'true'))
                ->whereHas('pensum.pestudio', fn ($q) => $q->where('status_active', 'true'));
        }

        if ($opts['pestudio_id']) {
            $query->whereHas('pensum', fn ($q) => $q->where('pestudio_id', $opts['pestudio_id']));
        }

        if ($opts['grado_id']) {
            $query->whereHas('seccion', fn ($q) => $q->where('grado_id', $opts['grado_id']));
        }

        if ($opts['seccion_id']) {
            $query->where('pevaluacions.seccion_id', $opts['seccion_id']);
        }

        if ($opts['profesor_id']) {
            $query->where('pevaluacions.profesor_id', $opts['profesor_id']);
        }

        return $query->orderBy('pevaluacions.id');
    }

    /**
     * Agrupa los contadores por Plan de Estudio.
     *
     * @return array<int, array{pestudio_id: int, name: string, to_create: int, to_update: int, skipped: int}>
     */
    private function summarizeByPestudio(Collection $toCreate, Collection $toUpdate, Collection $skipped): array
    {
        $groups = [];

        $bump = function (Pevaluacion $pevaluacion, string $bucket) use (&$groups): void {
            $pid = (int) ($pevaluacion->pensum?->pestudio_id ?? 0);
            $name = $pevaluacion->pensum?->pestudio?->full_name ?? 'Sin plan de estudio';

            if (! isset($groups[$pid])) {
                $groups[$pid] = [
                    'pestudio_id' => $pid,
                    'name' => $name,
                    'to_create' => 0,
                    'to_update' => 0,
                    'skipped' => 0,
                ];
            }

            $groups[$pid][$bucket]++;
        };

        foreach ($toCreate as $p) {
            $bump($p, 'to_create');
        }
        foreach ($toUpdate as $pair) {
            $bump($pair['source'], 'to_update');
        }
        foreach ($skipped as $item) {
            $bump($item['source'], 'skipped');
        }

        usort($groups, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return array_values($groups);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }
}
