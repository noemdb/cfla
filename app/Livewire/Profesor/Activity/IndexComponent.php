<?php

namespace App\Livewire\Profesor\Activity;

use App\Models\app\Academy\Achievement;
use App\Models\app\Academy\Activity;
use App\Models\app\Academy\Grado;
use App\Models\app\Academy\Lapso;
use App\Models\app\Academy\Pevaluacion;
use App\Models\app\Academy\Profesor;
use App\Models\app\Academy\Seccion;
use App\Models\User;
use App\Services\ActivityImprovementService;
use App\Services\ActivityLabelResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

class IndexComponent extends Component
{
    use WireUiActions, WithFileUploads, WithPagination;

    /** @var Activity */
    public $activity;

    public $achievement;

    public $seccion_id;

    public $activity_id;

    /** @var int|null Actividad pendiente de confirmar en el diálogo de borrado */
    public $activityToDelete = null;

    /** @var string|null Tema de la actividad pendiente de confirmar */
    public $activityToDeleteTopic = null;

    public $pevaluacion;

    public $pevaluacion_id;

    public $achievement_id;

    public $modeCreator;

    public $modeEdit;

    public $modeCreatorAchievement;

    public $modeEditAchievement;

    public $list_comment;

    public $list_seccions;

    public $grado_id;

    public $lapso_id;

    public $enable_edit;

    public $showDetailModal = false;

    public $detailActivity;

    public $showAchievementModal = false;

    // PLAN-ACTIVITIES-001: información complementaria
    public $showSupplementModal = false;

    public $supplementActivityId = null;

    public $supplementText = null;

    public $supplementImageUrl = null;

    public $supplementImage = null;

    /** @var string|null Imagen que había al abrir el modal (para limpiar huérfana al cambiar/borrar) */
    public $supplementOriginalImageUrl = null;

    /** @var string Tono/longitud para "Formatear texto": 'breve' | 'normal' | 'detallado' */
    public $supplementFormatMode = 'normal';

    /** @var bool Indicador de generación IA en curso del texto complementario */
    public $generatingSupplementText = false;

    /** @var bool Ya existe un registro de suplemento para la actividad (controla Eliminar) */
    public $supplementExists = false;

    /** @var string Pestaña activa del modal de suplemento: 'text' | 'image' | 'preview' */
    public $supplementTab = 'text';

    // Clone preview
    public $showCloneDetailModal = false;

    public $clonePreview = [];

    // S2526: Actividades de periodo anterior
    public $showS2526Modal = false;

    public $s2526Activities = [];

    public $s2526PendingAchievements = [];

    public $showS2526DetailModal = false;

    public $s2526DetailActivity = [];

    public $s2526DetailAchievements = [];

    public $s2526Search = '';

    public $s2526Lapso = '';

    public $s2526SortField = 'finicial';

    public $s2526SortDir = 'asc';

    public $s2526Lapsos = [];

    public $s2526Page = 1;

    public $s2526PerPage = 15;

    public $s2526Total = 0;

    public $s2526LastPage = 1;

    public $s2526From = 0;

    // Filters & Pagination
    public $search = '';

    public $paginate = 10;

    /** @var ActivityForm Form Object para los campos del formulario de actividad */
    public ActivityForm $activityForm;

    /** @var AchievementForm Form Object para el modal de indicadores */
    public AchievementForm $achievementForm;

    /** @var \Illuminate\Support\Collection */
    public $list_grado;

    public $list_seccion;

    public $list_lapso;

    public function updatedGradoId($value)
    {
        $this->list_seccion = ($this->grado_id)
            ? Seccion::where('grado_id', $this->grado_id)->pluck('name', 'id')
            : collect();
    }

    public function mount($id)
    {
        $user_id = Auth::id();
        $user = User::findOrFail($user_id);

        $this->activity = new Activity;
        $this->achievement = new Achievement;

        $this->pevaluacion = Pevaluacion::with([
            'pensum.asignatura',
            'pensum.grado',
            'pensum.pestudio',
            'seccion',
            'lapso',
            'profesor.user',
            'escala',
        ])->findOrFail($id);

        $this->pevaluacion_id = $id;
        // Labels específicos del peducativo asociado al pevaluacion
        // (activity_field_labels con fallback a COLUMN_COMMENTS).
        $this->list_comment = ActivityLabelResolver::forPevaluacion($this->pevaluacion);
        $grado = $this->pevaluacion->grado;

        // Descartar la sección actual de la lista de clonación
        $this->list_seccions = Seccion::where('grado_id', $grado?->id)
            ->where('id', '<>', $this->pevaluacion->seccion_id)
            ->where('status_active', 'true')
            ->pluck('name', 'id');

        // Listas para filtros
        $profesor = Profesor::where('user_id', $user_id)->first();
        $this->list_grado = $profesor
            ? Grado::whereHas('pensums.pevaluacions', fn ($q) => $q->where('profesor_id', $profesor->id))
                ->pluck('name', 'id')
            : collect();
        $this->list_seccion = collect();
        $this->list_lapso = Lapso::orderBy('name', 'asc')->pluck('name', 'id');

        // Bloqueo por precierre
        $lapso = $this->pevaluacion->lapso;
        if ($lapso && $lapso->date_preclosing && $lapso->time_preclosing) {
            $preclosingDateTime = Carbon::parse($lapso->date_preclosing->format('Y-m-d').' '.$lapso->time_preclosing);
            $this->enable_edit = now()->lt($preclosingDateTime);
        } else {
            $this->enable_edit = true;
        }
    }

    // ─── FILTER RESET PAGE ───────────────────────────────────────

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPaginate()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Activity::where('pevaluacion_id', $this->pevaluacion_id);

        // Filtro: búsqueda por texto
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('topic', 'like', '%'.$this->search.'%')
                    ->orWhere('thematic', 'like', '%'.$this->search.'%')
                    ->orWhere('references', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%')
                    ->orWhere('teaching', 'like', '%'.$this->search.'%')
                    ->orWhere('learning', 'like', '%'.$this->search.'%')
                    ->orWhere('observations', 'like', '%'.$this->search.'%');
            });
        }

        $activities = $query->with('supplement')->orderBy('finicial')
            ->paginate($this->paginate);

        return view('livewire.profesor.activity.index-component', [
            'activities' => $activities,
        ]);
    }

    // ─── MODOS ─────────────────────────────────────────────

    public function setCreate()
    {
        $this->close();
        $this->resetModel();
        $this->activity_id = null;
        $this->modeCreator = true;
    }

    public function setEditActivity($id)
    {
        $this->close();
        $this->modeEdit = true;
        $this->activity = Activity::findOrFail($id);
        $this->activity_id = $id;
        $this->activityForm->fillFromModel($this->activity);
    }

    public function addAchievement($id)
    {
        $this->close();
        $this->resetModel();
        $this->activity_id = null;
        $this->modeCreatorAchievement = true;
        $this->activity = Activity::findOrFail($id);
        $this->achievementForm->activity_id = $this->activity->id;
        $this->showAchievementModal = true;
    }

    public function setEditAchievement($id)
    {
        $this->close();
        $this->modeCreatorAchievement = true;
        $achievement = Achievement::findOrFail($id);
        $this->achievement_id = $id;
        $this->activity = $achievement->activity;
        $this->activity_id = $this->activity->id;
        // Poblar el Form Object con los datos del modelo
        $this->achievementForm->fillFromModel($achievement);
        $this->showAchievementModal = true;
    }

    // ─── DETALLE (MODAL) ──────────────────────────────────

    public function viewDetail($id)
    {
        $this->detailActivity = Activity::with('achievements')
            ->where('pevaluacion_id', $this->pevaluacion_id)
            ->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->detailActivity = null;
    }

    // ─── INFORMACIÓN COMPLEMENTARIA (PLAN-ACTIVITIES-001) ──────

    public function openSupplementModal($activityId)
    {
        $this->supplementActivityId = (int) $activityId;
        $supplement = \App\Models\app\Academy\ActivitySupplement::query()
            ->where('activity_id', $this->supplementActivityId)
            ->first();

        $this->supplementText = $supplement?->text;
        $this->supplementImageUrl = $supplement?->image_url;
        $this->supplementOriginalImageUrl = $supplement?->image_url;
        $this->supplementImage = null;
        $this->supplementFormatMode = 'normal';
        $this->supplementExists = ($supplement !== null);
        $this->supplementTab = 'text';
        $this->showSupplementModal = true;
    }

    public function updatedSupplementImage()
    {
        $this->validate([
            'supplementImage' => 'nullable|image|mimes:jpeg,jpg|max:4096',
        ]);

        $this->supplementImageUrl = $this->supplementImage->store('activity-supplements', 'public');
    }

    /**
     * Quita la imagen del suplemento actual (B5): borra el archivo local si
     * procede y deja la URL a null.
     */
    public function removeSupplementImage(): void
    {
        $this->deleteSupplementStoredImage($this->supplementImageUrl);
        $this->supplementImageUrl = null;
        $this->supplementImage = null;
    }

    /**
     * Borra del disco `public` una imagen local de suplemento si existe.
     * Solo limpia archivos dentro de `activity-supplements/` (no URLs externas).
     */
    private function deleteSupplementStoredImage(?string $url): void
    {
        if (empty($url) || ! str_starts_with($url, 'activity-supplements/')) {
            return;
        }

        try {
            Storage::disk('public')->delete($url);
        } catch (\Throwable $e) {
            Log::warning('No se pudo eliminar archivo de suplemento', ['path' => $url, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Cambia la pestaña activa del modal de suplemento ('text' | 'image' | 'preview').
     */
    public function setSupplementTab(string $tab): void
    {
        if (! in_array($tab, ['text', 'image', 'preview'], true)) {
            return;
        }
        $this->supplementTab = $tab;
    }

    public function saveSupplement()
    {
        $this->validate([
            'supplementActivityId' => 'required|integer|exists:activities,id',
            'supplementText' => 'nullable|string',
            'supplementImageUrl' => 'nullable|string|max:255',
        ]);

        // Si la imagen cambió, la anterior queda huérfana en el storage → borrarla (D2)
        if ($this->supplementImageUrl !== $this->supplementOriginalImageUrl) {
            $this->deleteSupplementStoredImage($this->supplementOriginalImageUrl);
        }

        \App\Models\app\Academy\ActivitySupplement::updateOrCreate(
            ['activity_id' => $this->supplementActivityId],
            [
                'text' => $this->supplementText ?: null,
                'image_url' => $this->supplementImageUrl ?: null,
            ],
        );

        $this->supplementExists = true;

        $this->notification()->success('Información complementaria', 'Se guardó la información de la actividad.');
        $this->closeSupplementModal();
    }

    /**
     * Elimina el registro de información complementaria de la actividad actual.
     */
    public function deleteSupplement()
    {
        // Borrar la imagen local del storage antes de quitar el registro (D2)
        $this->deleteSupplementStoredImage($this->supplementOriginalImageUrl);
        $this->deleteSupplementStoredImage($this->supplementImageUrl);

        // Borrar por instancia para que dispare observers/bitácora (D3) —
        // `where()->delete()` del query builder NO dispara eventos de modelo.
        $existing = \App\Models\app\Academy\ActivitySupplement::query()
            ->where('activity_id', $this->supplementActivityId)
            ->get();
        foreach ($existing as $row) {
            $row->delete();
        }

        $this->notification()->success('Información complementaria', 'Se eliminó la información de la actividad.');
        $this->closeSupplementModal();
    }

    public function closeSupplementModal()
    {
        $this->showSupplementModal = false;
        $this->supplementActivityId = null;
        $this->supplementText = null;
        $this->supplementImageUrl = null;
        $this->supplementOriginalImageUrl = null;
        $this->supplementImage = null;
        $this->supplementExists = false;
        $this->supplementTab = 'text';
        $this->supplementFormatMode = 'normal';
    }

    // ─── IA: GENERAR TEXTO COMPLEMENTARIO FORMATEADO (PLAN-ACTIVITIES-001) ──

    /**
     * Transforma el texto de información complementaria de la actividad
     * (`supplementText`) en Markdown mejor formateado, más organizado y con
     * mejor presentación, usando IA. Equivalente de `generateSlideText` del
     * LessonWizard, delegando en `ActivityImprovementService::improveSupplementText`.
     */
    public function generateSupplementText(): void
    {
        if (empty(trim($this->supplementText ?? ''))) {
            $this->notification()->warning(
                'Texto vacío',
                'Escribe algo antes de generar el contenido formateado.'
            );

            return;
        }

        $this->generatingSupplementText = true;

        try {
            $service = app(ActivityImprovementService::class);
            $result = $service->improveSupplementText(
                text: $this->supplementText,
                pensumId: $this->pevaluacion->pensum_id,
                profesorId: $this->pevaluacion->profesor_id,
                currentActivityId: $this->supplementActivityId,
                mode: $this->supplementFormatMode,
            );

            if (! $result['success']) {
                $this->notification()->error(
                    'Error al generar',
                    $result['error'] ?? 'No se pudo generar el contenido.'
                );

                return;
            }

            $this->supplementText = $result['content'];

            // C1: mostrar el modelo usado cuando esté disponible
            $modelLabel = ! empty($result['model'] ?? '') ? ' · '.$result['model'] : '';

            $this->notification()->success(
                'Texto formateado',
                'Se generó un Markdown organizado ('.mb_strlen($result['content'] ?? '')." caracteres).{$modelLabel}"
            );
        } catch (\Throwable $e) {
            Log::error('Error generando texto complementario con IA', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'activity' => $this->supplementActivityId,
            ]);

            $this->dialog()->confirm([
                'title' => 'No se pudo formatear el contenido',
                'description' => 'Ocurrió una situación inesperada con el servicio de IA. '
                    .'Tu texto no se modificó. ¿Deseas intentar de nuevo?',
                'icon' => 'warning',
                'accept' => [
                    'label' => 'Reintentar',
                    'method' => 'generateSupplementText',
                    'color' => 'primary',
                ],
                'reject' => [
                    'label' => 'Cerrar',
                ],
            ]);
        } finally {
            $this->generatingSupplementText = false;
        }
    }

    // ─── CRUD ──────────────────────────────────────────────

    public function save()
    {
        $this->activityForm->buildTeaching();

        try {
            $this->activityForm->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstTab = ActivityForm::firstTabWithError($e->validator->errors()->keys());
            if ($firstTab !== null) {
                $this->dispatch('activity-form-validation-failed', tab: $firstTab);
            }

            // Mostrar errores como toast notifications
            foreach ($e->validator->errors()->all() as $msg) {
                $this->notification()->error('Error de validación', $msg);
            }
            // Re-lanzar para que Livewire gestione los errores inline
            throw $e;
        }

        $draftKey = 'cfla:activity-draft:'.$this->pevaluacion_id.':'.($this->activity_id ?: 'new');

        $this->activityForm->pevaluacion_id = $this->pevaluacion->id;
        $this->activityForm->applyToModel($this->activity);

        // La notificación de creación la emite ActivityObserver::created()
        // (punto único para todas las vías: wizard, clonado, planning…).
        $this->activity->save();

        // Crear achievements pendientes (copiados desde s2526)
        if (! empty($this->s2526PendingAchievements)) {
            foreach ($this->s2526PendingAchievements as $ach) {
                $ach['activity_id'] = $this->activity->id;
                Achievement::create($ach);
            }
            $this->s2526PendingAchievements = [];
        }

        $this->dispatch('activity-form-saved', draftKey: $draftKey);

        $this->notification()->success(
            '¡Excelente, buen trabajo!',
            'Registro realizado exitosamente'
        );

        $this->resetModel();
        $this->activity_id = null;
        $this->close();
    }

    public function saveAchievement()
    {
        try {
            $this->achievementForm->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->validator->errors()->all() as $msg) {
                $this->notification()->error('Error de validación', $msg);
            }
            throw $e;
        }

        if ($this->achievement_id) {
            $achievement = Achievement::findOrFail($this->achievement_id);
        } else {
            $achievement = new Achievement;
        }

        $this->achievementForm->applyToModel($achievement);
        $achievement->save();

        $this->notification()->success(
            '¡Excelente, buen trabajo!',
            'Registro realizado exitosamente'
        );

        $this->resetModel();
        $this->close();
    }

    public function delActivity($id)
    {
        // Acotado a la pevaluacion del componente: sin este where un id
        // manipulado desde el navegador borraria actividades de otra pevaluacion.
        $activity = Activity::where('pevaluacion_id', $this->pevaluacion_id)->findOrFail($id);

        // Bloqueos de negocio (defensa en profundidad: askDelete ya los
        // verifica, pero delActivity puede invocarse directo). Los logs del
        // LMS son telemetría y se purgan en la transacción; los logros y las
        // asistencias (FK RESTRICT) sí bloquean el borrado.
        if ($activity->achievements()->exists()) {
            $this->forgetDeleteConfirmation();
            $this->notification()->warning(
                'No se puede eliminar',
                'La actividad tiene indicadores (logros) asociados. Elimínalos primero.'
            );

            return;
        }

        if ($this->activityHasAttendances($activity->id)) {
            $this->forgetDeleteConfirmation();
            $this->notification()->warning(
                'No se puede eliminar',
                'La actividad tiene asistencias registradas. No se puede eliminar.'
            );

            return;
        }

        try {
            DB::transaction(function () use ($activity) {
                // lms_activity_logs.activity_id es ON DELETE RESTRICT: purgar
                // la telemetría antes de borrar (igual que emptyActivities()).
                // El resto (publications, sections, resources, links, embeds,
                // progress, assessments, comments, reads, supplements,
                // achievements) es ON DELETE CASCADE.
                $activity->lmsLogs()->delete();
                $activity->delete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            // FK 1451 por carrera u otro RESTRICT no previsto: aviso
            // amigable en vez del 500 de producción (activity id 85).
            Log::warning('delActivity bloqueado por FK', [
                'activity_id' => $activity->id,
                'pevaluacion_id' => $this->pevaluacion_id,
                'error' => $e->getMessage(),
            ]);
            $this->forgetDeleteConfirmation();
            $this->notification()->warning(
                'No se puede eliminar',
                'La actividad tiene registros asociados (auditoría o asistencias) y no se puede eliminar.'
            );

            return;
        }

        $this->close();
        $this->resetModel();
        $this->activity_id = null;
        $this->forgetDeleteConfirmation();

        $this->notification()->success(
            '¡Excelente, buen trabajo!',
            'Registro eliminado exitosamente'
        );
    }

    // ─── CONFIRMACIÓN DE ELIMINACIÓN (x-dialog) ───────────

    /**
     * Abre el diálogo de confirmación. Replica en el servidor los mismos
     * bloqueos que el botón deshabilita en la vista: si la actividad tiene
     * logros asociados no se puede eliminar, así que no se pide confirmación.
     * Las asistencias (lms_activity_attendances, FK RESTRICT) también
     * bloquean; los logs del LMS (telemetría) se purgan al borrar y no
     * bloquean.
     */
    public function askDelete($id): void
    {
        $activity = Activity::where('pevaluacion_id', $this->pevaluacion_id)->findOrFail($id);

        if ($activity->achievements()->exists()) {
            $this->notification()->warning(
                'No se puede eliminar',
                'La actividad tiene indicadores (logros) asociados. Elimínalos primero.'
            );

            return;
        }

        if ($this->activityHasAttendances($activity->id)) {
            $this->notification()->warning(
                'No se puede eliminar',
                'La actividad tiene asistencias registradas. No se puede eliminar.'
            );

            return;
        }

        $this->activityToDelete = (int) $activity->id;
        $this->activityToDeleteTopic = (string) $activity->topic;

        $this->dialog()->id('activity-delete')->show([
            'icon' => 'warning',
            'close' => false,
        ]);
    }

    public function cancelDelete(): void
    {
        $this->forgetDeleteConfirmation();
    }

    /**
     * Limpia el estado de la confirmación. El cierre visual del `x-dialog` lo
     * hace el navegador con `close()` (Alpine): la API de diálogo de WireUI 2
     * solo expone `show()`/`confirm()` desde PHP, no `dismiss()`.
     */
    private function forgetDeleteConfirmation(): void
    {
        $this->activityToDelete = null;
        $this->activityToDeleteTopic = null;
    }

    /**
     * Indica si la actividad tiene asistencias (lms_activity_attendances,
     * FK ON DELETE RESTRICT). Sin modelo Eloquent propio: consulta directa
     * con guarda por si la tabla no existe en el entorno.
     */
    private function activityHasAttendances(int $activityId): bool
    {
        try {
            if (! Schema::hasTable('lms_activity_attendances')) {
                return false;
            }

            return DB::table('lms_activity_attendances')
                ->where('activity_id', $activityId)
                ->exists();
        } catch (\Throwable $e) {
            Log::warning('No se pudo verificar asistencias de la actividad', [
                'activity_id' => $activityId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function deleteAchievement($id)
    {
        $achievement = Achievement::findOrFail($id);
        if ($achievement) {
            $achievement->delete();
            $this->close();
            $this->achievement = new Achievement;
            $this->achievement_id = null;
            $this->activity = new Activity;
            $this->activity_id = null;

            $this->notification()->success(
                '¡Excelente, buen trabajo!',
                'El registro fue eliminado exitosamente'
            );
        }
    }

    public function emptyActivities()
    {
        $activities = Activity::where('pevaluacion_id', $this->pevaluacion_id)->get();

        if ($activities->isEmpty()) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'NO se encontraron actividades para eliminar'
            );

            return;
        }

        $count = 0;
        $skipped = 0;
        foreach ($activities as $activity) {
            // Las asistencias son RESTRICT y no se purgan: se omiten para
            // no abortar el vaciado con un 500 (FK 1451).
            if ($this->activityHasAttendances($activity->id)) {
                $skipped++;
                continue;
            }

            try {
                DB::transaction(function () use ($activity) {
                    $activity->achievements()->delete();
                    $activity->lmsLogs()->delete();
                    $activity->lmsPublication()?->delete();
                    $activity->lmsSections()->delete();
                    $activity->lmsResources()->delete();
                    $activity->lmsLinks()->delete();
                    $activity->lmsHtmlEmbeds()->delete();
                    $activity->delete();
                });
                $count++;
            } catch (\Illuminate\Database\QueryException $e) {
                Log::warning('emptyActivities: actividad omitida por FK', [
                    'activity_id' => $activity->id,
                    'error' => $e->getMessage(),
                ]);
                $skipped++;
            }
        }

        if ($count > 0) {
            $msg = "{$count} actividades eliminadas exitosamente";
            if ($skipped > 0) {
                $msg .= ". {$skipped} omitidas por tener asistencias o registros asociados.";
            }
            $this->notification()->success(
                '¡Excelente, buen trabajo!',
                $msg
            );
        } else {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'NO se eliminó ningún registro'
            );
        }
    }

    // ─── CLONACIÓN ─────────────────────────────────────────

    public function previewClone()
    {
        $pevaluacion = Pevaluacion::findOrFail($this->pevaluacion_id);
        $seccion = Seccion::find($this->seccion_id);

        if (! $seccion) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'Seleccione una sección para previsualizar'
            );

            return;
        }

        $target = Pevaluacion::query()
            ->where('profesor_id', $pevaluacion->profesor_id)
            ->where('lapso_id', $pevaluacion->lapso_id)
            ->where('pensum_id', $pevaluacion->pensum_id)
            ->where('seccion_id', $seccion->id);

        $target = ($pevaluacion->grupo_estable_id)
            ? $target->where('grupo_estable_id', $pevaluacion->grupo_estable_id)
            : $target;

        $target = $target->with('activities.achievements')->first();

        if (! $target) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'No se encontró carga académica para la sección seleccionada'
            );

            return;
        }

        $this->clonePreview = [
            'seccion_name' => $seccion->name,
            'grado_name' => $target->grado?->name ?? '—',
            'asignatura_name' => $target->pensum?->asignatura?->name ?? '—',
            'lapso_name' => $target->lapso?->name ?? '—',
            'total_activities' => $target->activities->count(),
            'total_achievements' => $target->activities->sum(fn ($a) => $a->achievements->count()),
            'activities' => $target->activities->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'finicial' => $a->finicial,
                'ffinal' => $a->ffinal,
                'topic' => $a->topic,
                'thematic' => $a->thematic,
                'description' => $a->description,
                'teaching' => Str::limit($a->teaching, 80),
                'learning' => Str::limit($a->learning, 80),
                'observations' => Str::limit($a->observations, 80),
                'references' => Str::limit($a->references, 60),
                'status' => $a->status,
                'achievements_count' => $a->achievements->count(),
                'achievements' => $a->achievements->map(fn ($ach) => [
                    'id' => $ach->id,
                    'name' => $ach->name,
                ])->toArray(),
            ])->toArray(),
        ];

        $this->showCloneDetailModal = true;
    }

    public function closeCloneDetailModal()
    {
        $this->showCloneDetailModal = false;
        $this->clonePreview = [];
    }

    public function clone()
    {
        $pevaluacion = Pevaluacion::findOrFail($this->pevaluacion_id);
        $seccion = Seccion::find($this->seccion_id);

        if (! $seccion) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'Seleccione una sección que contenga actividades'
            );

            return;
        }

        $pevaluacion_new = Pevaluacion::query()
            ->where('profesor_id', $pevaluacion->profesor_id)
            ->where('lapso_id', $pevaluacion->lapso_id)
            ->where('pensum_id', $pevaluacion->pensum_id)
            ->where('seccion_id', $seccion->id);

        $pevaluacion_new = ($pevaluacion->grupo_estable_id)
            ? $pevaluacion_new->where('grupo_estable_id', $pevaluacion->grupo_estable_id)
            : $pevaluacion_new;

        $pevaluacion_new = $pevaluacion_new->first();

        if (! $pevaluacion_new) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'NO se registró ninguna operación'
            );

            return;
        }

        $activities = $pevaluacion_new->activities;

        if ($activities->isEmpty()) {
            $this->notification()->error(
                '¡Ocurrieron errores!',
                'NO se registró ninguna operación'
            );

            return;
        }

        foreach ($activities as $activity) {
            $arr = $activity->toArray();
            $arr['pevaluacion_id'] = $pevaluacion->id;
            $arr['comments'] = null;
            $activity_new = Activity::create($arr);

            foreach ($activity->achievements as $achievement) {
                $ach_arr = $achievement->toArray();
                $ach_arr['activity_id'] = $activity_new->id;
                Achievement::create($ach_arr);
            }
        }

        $this->notification()->success(
            '¡Excelente, buen trabajo!',
            'Registro realizado exitosamente'
        );
    }

    // ─── HELPERS ───────────────────────────────────────────

    public function toggleWeighting()
    {
        $this->achievementForm->toggleWeighting();
    }

    public function close()
    {
        $this->modeCreator = false;
        $this->modeEdit = false;
        $this->modeCreatorAchievement = false;
        $this->modeEditAchievement = false;
        $this->showAchievementModal = false;
        $this->activityForm->reset();
        $this->achievementForm->resetForm();
        $this->s2526PendingAchievements = [];
    }

    // ─── S2526: ACTIVIDADES PERIODO ANTERIOR ──────────────────

    public function openS2526Modal()
    {
        $this->s2526Search = '';
        $this->s2526Lapso = '';
        $this->s2526SortField = 'finicial';
        $this->s2526SortDir = 'asc';
        $this->s2526Page = 1;
        $this->loadS2526Lapsos();
        $this->loadS2526Activities();
        $this->showS2526Modal = true;
    }

    public function closeS2526Modal()
    {
        $this->showS2526Modal = false;
        $this->s2526Activities = null;
    }

    public function loadS2526Lapsos()
    {
        $this->s2526Lapsos = DB::connection('s2526')
            ->table('lapsos')
            ->join('pevaluacions', 'pevaluacions.lapso_id', '=', 'lapsos.id')
            ->where('pevaluacions.pensum_id', $this->pevaluacion->pensum_id)
            ->distinct()
            ->orderBy('lapsos.name')
            ->pluck('lapsos.name', 'lapsos.id')
            ->toArray();
    }

    public function loadS2526Activities()
    {
        $query = DB::connection('s2526')
            ->table('activities')
            ->join('pevaluacions', 'activities.pevaluacion_id', '=', 'pevaluacions.id')
            ->join('lapsos', 'pevaluacions.lapso_id', '=', 'lapsos.id')
            ->join('seccions', 'pevaluacions.seccion_id', '=', 'seccions.id')
            ->where('pevaluacions.pensum_id', $this->pevaluacion->pensum_id)
            ->select(
                'activities.*',
                'lapsos.name as lapso_name',
                'seccions.name as seccion_name'
            );

        // Búsqueda por texto
        if ($this->s2526Search) {
            $query->where(function ($q) {
                $q->where('activities.topic', 'like', '%'.$this->s2526Search.'%')
                    ->orWhere('activities.teaching', 'like', '%'.$this->s2526Search.'%')
                    ->orWhere('activities.description', 'like', '%'.$this->s2526Search.'%');
            });
        }

        // Filtro por lapso
        if ($this->s2526Lapso) {
            $query->where('pevaluacions.lapso_id', $this->s2526Lapso);
        }

        // Ordenamiento
        $query->orderBy('activities.'.$this->s2526SortField, $this->s2526SortDir);

        // Paginate manually to avoid Livewire serialization issues with stdClass
        $total = $query->count();
        $this->s2526Total = $total;
        $this->s2526LastPage = max(1, (int) ceil($total / $this->s2526PerPage));
        $this->s2526Page = min($this->s2526Page, $this->s2526LastPage);

        $this->s2526From = ($this->s2526Page - 1) * $this->s2526PerPage + 1;

        $items = $query
            ->skip(($this->s2526Page - 1) * $this->s2526PerPage)
            ->take($this->s2526PerPage)
            ->get()
            ->map(function ($item) {
                return (array) $item;
            })
            ->toArray();

        $this->s2526Activities = $items;
    }

    public function updatedS2526Search()
    {
        $this->s2526Page = 1;
        $this->loadS2526Activities();
    }

    public function updatedS2526Lapso()
    {
        $this->s2526Page = 1;
        $this->loadS2526Activities();
    }

    public function sortS2526($field)
    {
        if ($this->s2526SortField === $field) {
            $this->s2526SortDir = $this->s2526SortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->s2526SortField = $field;
            $this->s2526SortDir = 'asc';
        }
        $this->s2526Page = 1;
        $this->loadS2526Activities();
    }

    public function gotoPageS2526($page)
    {
        $this->s2526Page = $page;
        $this->loadS2526Activities();
    }

    public function s2526ViewDetail($index)
    {
        if (isset($this->s2526Activities[$index])) {
            $this->s2526DetailActivity = $this->s2526Activities[$index];
            $this->s2526DetailAchievements = DB::connection('s2526')
                ->table('achievements')
                ->where('activity_id', $this->s2526DetailActivity['id'])
                ->get()
                ->map(fn ($item) => (array) $item)
                ->toArray();
            $this->showS2526DetailModal = true;
        }
    }

    public function closeS2526DetailModal()
    {
        $this->showS2526DetailModal = false;
        $this->s2526DetailActivity = [];
        $this->s2526DetailAchievements = [];
    }

    public function s2526CopyToPlan($index)
    {
        if (! isset($this->s2526Activities[$index])) {
            return;
        }

        $act = $this->s2526Activities[$index];

        // Cerrar modales s2526
        $this->showS2526Modal = false;
        $this->showS2526DetailModal = false;

        // Reset y preparar form de creación
        $this->close();
        $this->resetModel();
        $this->activity_id = null;

        // Poblar el form con los datos de la actividad del periodo anterior
        $act['pevaluacion_id'] = $this->pevaluacion_id;
        $this->activityForm->fillFromArray($act);

        // Limpiar fechas para que el usuario establezca las nuevas
        $this->activityForm->finicial = null;
        $this->activityForm->ffinal = null;

        // Cargar achievements de la actividad fuente desde s2526
        $this->s2526PendingAchievements = DB::connection('s2526')
            ->table('achievements')
            ->where('activity_id', $act['id'])
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'weighting' => $item->weighting,
                'status_quantitative_weighting' => $item->status_quantitative_weighting ?? false,
            ])
            ->toArray();

        // Mostrar el formulario de creación
        $this->modeCreator = true;
    }

    /**
     * Copiar desde la actividad mostrada en el modal de detalle s2526.
     */
    public function s2526CopyFromDetail()
    {
        if (empty($this->s2526DetailActivity)) {
            return;
        }

        $act = $this->s2526DetailActivity;

        // Cerrar modales s2526
        $this->showS2526Modal = false;
        $this->showS2526DetailModal = false;

        // Reset y preparar form de creación
        $this->close();
        $this->resetModel();
        $this->activity_id = null;

        // Poblar el form con los datos de la actividad del periodo anterior
        $act['pevaluacion_id'] = $this->pevaluacion_id;
        $this->activityForm->fillFromArray($act);

        // Limpiar fechas para que el usuario establezca las nuevas
        $this->activityForm->finicial = null;
        $this->activityForm->ffinal = null;

        // Cargar achievements de la actividad fuente desde s2526
        $this->s2526PendingAchievements = DB::connection('s2526')
            ->table('achievements')
            ->where('activity_id', $act['id'])
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'weighting' => $item->weighting,
                'status_quantitative_weighting' => $item->status_quantitative_weighting ?? false,
            ])
            ->toArray();

        // Mostrar el formulario de creación
        $this->modeCreator = true;
    }

    // ─── AI IMPROVEMENT ─────────────────────────────────────

    /**
     * Mejora el contenido de la actividad usando IA (OpenRouter → Nvidia → Kimi).
     *
     * Toma como contexto el referente normativo del pensum y las actividades
     * previas del profesor para enriquecer todos los campos pedagógicos.
     */
    public function improveActivity(): void
    {
        if (! $this->enable_edit) {
            $this->notification()->error('Error', 'No se puede editar en este momento.');

            return;
        }

        try {
            // Reunir datos actuales del formulario
            $currentData = [
                'description' => $this->activityForm->description ?? '',
                'topic' => $this->activityForm->topic ?? '',
                'thematic' => $this->activityForm->thematic ?? '',
                'references' => $this->activityForm->references ?? '',
                'teachingStart' => $this->activityForm->teachingStart ?? '',
                'teachingContent' => $this->activityForm->teachingContent ?? '',
                'teachingEnd' => $this->activityForm->teachingEnd ?? '',
            ];

            $service = app(ActivityImprovementService::class);
            $result = $service->improve(
                currentData: $currentData,
                pensumId: $this->pevaluacion->pensum_id,
                profesorId: $this->pevaluacion->profesor_id,
                currentActivityId: $this->activity_id,
            );

            // Poblar el formulario con el contenido mejorado
            $this->activityForm->description = $result['description'] ?? $this->activityForm->description;
            $this->activityForm->topic = $result['topic'] ?? $this->activityForm->topic;
            $this->activityForm->thematic = $result['thematic'] ?? $this->activityForm->thematic;
            $this->activityForm->references = $result['references'] ?? $this->activityForm->references;
            $this->activityForm->teachingStart = $result['teachingStart'] ?? $this->activityForm->teachingStart;
            $this->activityForm->teachingContent = $result['teachingContent'] ?? $this->activityForm->teachingContent;
            $this->activityForm->teachingEnd = $result['teachingEnd'] ?? $this->activityForm->teachingEnd;

            $this->notification()->success(
                '¡Contenido mejorado!',
                'La IA ha mejorado el contenido de la actividad basándose en el referente normativo y actividades previas.'
            );
        } catch (\Throwable $e) {
            // ── Log técnico completo (para depuración) ──
            Log::error('Error mejorando actividad con IA', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'activity' => $this->activity_id,
                'pevaluacion' => $this->pevaluacion_id,
            ]);

            // ── Notificación adecuada: todos los servicios de IA fallaron ──
            $this->notification()->error(
                'Servicio de IA no disponible',
                'Todos los servicios de IA fallaron (OpenRouter → Nvidia → Kimi). '
                .'Revisa la configuración de las claves de API en el servidor (config de OpenRouter/Nvidia/Kimi) '
                .'o intenta de nuevo más tarde.'
            );

            // ── Confirm amigable con reintento (NO exponer detalles
            //    técnicos al usuario — el profesor ve un toast claro) ──
            $this->dialog()->confirm([
                'title' => 'No se pudo mejorar el contenido',
                'description' => 'Ocurrió una situación inesperada con el servicio de IA. '
                    .'Tu actividad no se modificó. ¿Deseas intentar de nuevo?',
                'icon' => 'warning',
                'accept' => [
                    'label' => 'Reintentar',
                    'method' => 'improveActivity',
                    'color' => 'primary',
                ],
                'reject' => [
                    'label' => 'Cerrar',
                ],
            ]);
        }
    }

    public function resetModel()
    {
        $this->activity = new Activity;

        $this->achievement_id = null;
        $this->activityForm->reset();
        $this->achievementForm->resetForm();
    }
}
