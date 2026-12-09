<?php

namespace App\Livewire\Planning\Pevaluacion;

use App\Livewire\Forms\Planning\PevaluacionForm;
use App\Models\app\Academy\Escala;
use App\Models\app\Academy\Grado;
use App\Models\app\Academy\GrupoEstable;
use App\Models\app\Academy\Lapso;
use App\Models\app\Academy\Pensum;
use App\Models\app\Academy\Pestudio;
use App\Models\app\Academy\Pevaluacion;
use App\Models\app\Academy\Profesor;
use App\Models\app\Academy\Seccion;
use App\Services\Planning\PevaluacionReplicateService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

class IndexComponent extends Component
{
    use WireUiActions, WithPagination;

    // Modal modes
    public $modeIndex = true;

    public $modeForm = false;

    // Form Object
    public PevaluacionForm $form;

    // Select lists del formulario (cascading)
    public $pestudios;

    public $grados = [];

    public $secciones = [];

    public $pensums = [];

    public $profesors = [];

    public $profesors_search = '';

    public $lapsos;

    public $escalas;

    public $grupos_estables;

    // Filters
    public $search = '';

    public $filter_pestudio = '';

    public $filter_profesor = '';

    public $filter_grado = '';

    public $filter_seccion = '';

    public $filter_asignatura = '';

    public $filter_lapso = '';

    // Filtro por estado del pensum: '' = todos (true/false/null),
    // 'active' = solo pensums activos, 'inactive' = pensums inactivos (false/null).
    public $filter_pensum_status = '';

    // Opciones de los selects de filtro (independientes de las del formulario)
    public $filter_grados = [];

    public $filter_secciones = [];

    public $filter_asignaturas = [];

    // Sorting
    public $sortField = 'pevaluacions.created_at';

    public $sortDirection = 'desc';

    // Confirm delete
    public $confirmDeleteId = null;

    // Preview
    public $previewMode = false;

    public $previewPevaluacion = null;

    // Wizard: Réplica de carga académica (Momento 1 → Momento 2)
    public bool $modeReplicate = false;

    public int $repStep = 1;

    public int $repFromLapsoId = 1;

    public int $repToLapsoId = 2;

    public $repPestudioId = '';

    public $repGradoId = '';

    public $repSeccionId = '';

    public $repProfesorId = '';

    public array $repGrados = [];

    public array $repSecciones = [];

    public bool $repOnlyPlanningModule = true;

    public bool $repOnlyActivePensum = true;

    public bool $repOnlyActiveChain = true;

    public bool $repCopyObjetivo = false;

    public bool $repCopyDescription = false;

    public bool $repCopyObservations = false;

    public bool $repCopyCategory = false;

    public string $repOnConflict = PevaluacionReplicateService::CONFLICT_SKIP;

    public ?array $repPreview = null;

    public ?string $repPreviewError = null;

    /** @var array<int> */
    public array $repSelectedIds = [];

    public bool $repConfirm = false;

    public ?array $repResult = null;

    // Pagination
    public $paginate = 15;

    public function mount()
    {
        $this->pestudios = Pestudio::where('planning_module', true)
            ->where('status_active', 'true')
            ->orderBy('name')
            ->get()
            ->pluck('full_name', 'id');

        $this->lapsos = Lapso::orderBy('id')
            ->get()
            ->pluck('full_name', 'id');

        $this->escalas = Escala::orderBy('name')
            ->get()
            ->pluck('name', 'id');

        $this->grupos_estables = GrupoEstable::where('status_active', true)
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id');

        $this->profesors = Profesor::where('status_active', true)
            ->orderBy('lastname')
            ->orderBy('name')
            ->get()
            ->pluck('full_name', 'id');

        $this->close();
    }

    public function render()
    {
        $query = Pevaluacion::with([
            'profesor', 'lapso', 'seccion', 'pensum.asignatura', 'pensum.pestudio',
            'pensum.grado', 'grupoEstable',
        ])
            ->withCount('activities')
            ->withPlanningModule();

        // Filtro opcional por estado del pensum. Por defecto se muestran todas
        // las pevaluaciones (pensum activo, inactivo o nulo).
        if ($this->filter_pensum_status === 'active') {
            $query->withActivePensum();
        } elseif ($this->filter_pensum_status === 'inactive') {
            $query->withInactivePensum();
        }

        // Search across related models
        if ($this->search) {
            $query->where(function ($q) {
                $q->whereHas('profesor', fn ($sq) => $sq->where('name', 'like', "%{$this->search}%")
                    ->orWhere('lastname', 'like', "%{$this->search}%"))
                    ->orWhereHas('pensum.asignatura', fn ($sq) => $sq->where('name', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%"))
                    ->orWhereHas('seccion', fn ($sq) => $sq->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('lapso', fn ($sq) => $sq->where('name', 'like', "%{$this->search}%"));
            });
        }

        // Filters
        if ($this->filter_pestudio) {
            $query->whereHas('pensum.pestudio', fn ($q) => $q->where('id', $this->filter_pestudio));
        }
        if ($this->filter_profesor) {
            $query->where('profesor_id', $this->filter_profesor);
        }
        if ($this->filter_grado) {
            $query->whereHas('seccion', fn ($q) => $q->where('grado_id', $this->filter_grado));
        }
        if ($this->filter_seccion) {
            $query->where('seccion_id', $this->filter_seccion);
        }
        if ($this->filter_asignatura) {
            $query->whereHas('pensum', fn ($q) => $q->where('asignatura_id', $this->filter_asignatura));
        }
        if ($this->filter_lapso) {
            $query->where('lapso_id', $this->filter_lapso);
        }

        $pevaluacions = $query->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->paginate);

        return view('livewire.planning.pevaluacion.index-component', [
            'pevaluacions' => $pevaluacions,
        ]);
    }

    // ─── CASCADING SELECTS ──────────────────────────────────────

    public function updatedFormPestudioId($value)
    {
        $this->form->grado_id = null;
        $this->form->seccion_id = null;
        $this->form->pensum_id = null;
        $this->form->profesor_id = null;

        if ($value) {
            $this->grados = Grado::where('pestudio_id', $value)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();

            $this->profesors = Profesor::where('status_active', true)
                ->orderBy('lastname')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->grados = [];
            $this->secciones = [];
            $this->pensums = [];
        }
    }

    public function updatedFormGradoId($value)
    {
        $this->form->seccion_id = null;
        $this->form->pensum_id = null;

        if ($value && $this->form->pestudio_id) {
            $this->secciones = Seccion::where('grado_id', $value)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();

            $this->pensums = Pensum::whereHas('grado', fn ($q) => $q->where('id', $value))
                ->whereHas('pestudio', fn ($q) => $q->where('id', $this->form->pestudio_id))
                ->where('status_active', true)
                ->with('asignatura')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->secciones = [];
            $this->pensums = [];
        }
    }

    // ─── FILTERS UPDATE RESET PAGE ──────────────────────────────

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterPestudio()
    {
        $this->resetPage();
    }

    public function updatingFilterProfesor()
    {
        $this->resetPage();
    }

    public function updatingFilterGrado()
    {
        $this->resetPage();
        $this->filter_seccion = '';
    }

    public function updatingFilterSeccion()
    {
        $this->resetPage();
    }

    public function updatingFilterAsignatura()
    {
        $this->resetPage();
    }

    public function updatingFilterLapso()
    {
        $this->resetPage();
    }

    public function updatingFilterPensumStatus()
    {
        $this->resetPage();
    }

    public function updatingPaginate()
    {
        $this->resetPage();
    }

    public function updatedFilterPestudio($value)
    {
        $this->filter_grado = '';
        $this->filter_seccion = '';
        $this->filter_secciones = [];
        $this->filter_asignatura = '';

        if ($value) {
            $this->filter_grados = Grado::where('pestudio_id', $value)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->filter_grados = [];
        }

        $this->loadFilterAsignaturas();
    }

    public function updatedFilterGrado($value)
    {
        $this->filter_seccion = '';

        if ($value && $this->filter_pestudio) {
            $this->filter_secciones = Seccion::where('grado_id', $value)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->filter_secciones = [];
        }

        $this->loadFilterAsignaturas();

        // Si la asignatura elegida ya no aplica al grado seleccionado, se limpia.
        if ($this->filter_asignatura && ! array_key_exists($this->filter_asignatura, $this->filter_asignaturas)) {
            $this->filter_asignatura = '';
        }
    }

    /**
     * Carga las asignaturas disponibles para filtrar, acotadas por el plan de
     * estudio y (si hay) el grado seleccionados. Se obtienen a través de los
     * pensums activos: pevaluacion → pensum → asignatura.
     */
    private function loadFilterAsignaturas(): void
    {
        if (! $this->filter_pestudio) {
            $this->filter_asignaturas = [];

            return;
        }

        $this->filter_asignaturas = Pensum::query()
            ->where('pestudio_id', $this->filter_pestudio)
            ->when($this->filter_grado, fn ($q) => $q->where('grado_id', $this->filter_grado))
            ->where('status_active', true)
            ->with('asignatura')
            ->get()
            ->pluck('asignatura.full_name', 'asignatura.id')
            ->filter()
            ->sort()
            ->toArray();
    }

    /**
     * Restaura el estado de filtros desde localStorage en un único round-trip,
     * reconstruyendo las cascadas dependientes (grados/secciones). Evita la
     * carrera que producía hacer $wire.set() por cada clave.
     */
    public function restoreFilters(array $filters): void
    {
        $this->search = (string) ($filters['search'] ?? '');
        $this->filter_pestudio = $filters['filter_pestudio'] ?? '';
        $this->filter_profesor = $filters['filter_profesor'] ?? '';
        $this->filter_grado = $filters['filter_grado'] ?? '';
        $this->filter_seccion = $filters['filter_seccion'] ?? '';
        $this->filter_asignatura = $filters['filter_asignatura'] ?? '';
        $this->filter_lapso = $filters['filter_lapso'] ?? '';
        $this->filter_pensum_status = in_array(
            $filters['filter_pensum_status'] ?? '',
            ['active', 'inactive'],
            true
        ) ? $filters['filter_pensum_status'] : '';

        $this->filter_grados = $this->filter_pestudio
            ? Grado::where('pestudio_id', $this->filter_pestudio)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray()
            : [];

        $this->filter_secciones = ($this->filter_grado && $this->filter_pestudio)
            ? Seccion::where('grado_id', $this->filter_grado)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray()
            : [];

        $this->loadFilterAsignaturas();

        if ($this->filter_asignatura && ! array_key_exists($this->filter_asignatura, $this->filter_asignaturas)) {
            $this->filter_asignatura = '';
        }

        $this->resetPage();
    }

    // ─── SORTING ────────────────────────────────────────────────

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    // ─── FORM ────────────────────────────────────────────────────

    public function create()
    {
        $this->form->resetForm();
        $this->grados = [];
        $this->secciones = [];
        $this->pensums = [];
        $this->profesors = [];
        $this->close();
        $this->modeForm = true;

        // Prefill del formulario con los filtros activos, si los hubiera.
        if ($this->filter_pestudio) {
            $this->form->pestudio_id = (int) $this->filter_pestudio;
            $this->grados = Grado::where('pestudio_id', $this->form->pestudio_id)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
            $this->profesors = Profesor::where('status_active', true)
                ->orderBy('lastname')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        }

        if ($this->filter_grado && $this->filter_pestudio) {
            $this->form->grado_id = (int) $this->filter_grado;
            $this->secciones = Seccion::where('grado_id', $this->form->grado_id)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
            $this->pensums = Pensum::whereHas('grado', fn ($q) => $q->where('id', $this->form->grado_id))
                ->whereHas('pestudio', fn ($q) => $q->where('id', $this->form->pestudio_id))
                ->where('status_active', true)
                ->with('asignatura')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        }

        if ($this->filter_seccion) {
            $this->form->seccion_id = (int) $this->filter_seccion;
        }

        if ($this->filter_asignatura && $this->form->pestudio_id && $this->form->grado_id) {
            $pensum = Pensum::where('asignatura_id', (int) $this->filter_asignatura)
                ->whereHas('grado', fn ($q) => $q->where('id', $this->form->grado_id))
                ->whereHas('pestudio', fn ($q) => $q->where('id', $this->form->pestudio_id))
                ->where('status_active', true)
                ->first();
            if ($pensum) {
                $this->form->pensum_id = (int) $pensum->id;
            }
        }

        if ($this->filter_profesor) {
            $this->form->profesor_id = (int) $this->filter_profesor;
        }

        if ($this->filter_lapso) {
            $this->form->lapso_id = (int) $this->filter_lapso;
        }
    }

    public function edit($id)
    {
        $pevaluacion = Pevaluacion::with([
            'seccion', 'pensum',
        ])->findOrFail($id);

        // Check if lapso is closed
        if ($pevaluacion->is_lapso_closed) {
            $this->notification()->error(
                title: 'Lapso Cerrado',
                description: 'No se puede editar una carga académica de un lapso cerrado.'
            );

            return;
        }

        // Load form data from the pevaluacion
        $this->form->loadFromPevaluacion($pevaluacion);

        // Load cascading lists based on the loaded values
        $this->grados = Grado::where('pestudio_id', $this->form->pestudio_id)
            ->where('status_active', 'true')
            ->orderBy('name')
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        $this->secciones = Seccion::where('grado_id', $this->form->grado_id)
            ->where('status_active', true)
            ->orderBy('name')
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        $this->pensums = Pensum::whereHas('grado', fn ($q) => $q->where('id', $this->form->grado_id))
            ->whereHas('pestudio', fn ($q) => $q->where('id', $this->form->pestudio_id))
            ->where('status_active', true)
            ->with('asignatura')
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        $this->close();
        $this->modeForm = true;
    }

    public function save()
    {
        $this->validate();

        // Validar unicidad compuesta
        // (lapso_id + seccion_id + pensum_id + grupo_estable_id)
        // El grupo estable forma parte de la clave: un mismo pensum puede
        // dictarse en la misma sección y lapso bajo distintos grupos estables
        // (p. ej. talleres electivos con distintos profesores).
        $grupoEstableId = $this->form->grupo_estable_id ?: null;

        $exists = Pevaluacion::where('lapso_id', $this->form->lapso_id)
            ->where('seccion_id', $this->form->seccion_id)
            ->where('pensum_id', $this->form->pensum_id);

        if ($grupoEstableId) {
            $exists->where('grupo_estable_id', $grupoEstableId);
        } else {
            $exists->whereNull('grupo_estable_id');
        }

        if ($this->form->isEditing) {
            $exists->where('id', '!=', $this->form->pevaluacion_id);
        }

        if ($exists->exists()) {
            $this->notification()->error(
                title: 'Carga Académica Duplicada',
                description: 'Ya existe una asignación para esta área de formación, sección, lapso y grupo estable.'
            );

            return;
        }

        $data = $this->form->getData();

        if ($this->form->isEditing) {
            $pevaluacion = Pevaluacion::findOrFail($this->form->pevaluacion_id);
            $pevaluacion->update($data);
            $this->notification()->success(
                title: 'Carga Académica Actualizada',
                description: 'La asignación se actualizó correctamente.'
            );
        } else {
            Pevaluacion::create($data);
            $this->notification()->success(
                title: 'Carga Académica Creada',
                description: 'La asignación se creó correctamente.'
            );
        }

        $this->close();
        $this->modeIndex = true;
    }

    // ─── DELETE ──────────────────────────────────────────────────

    public function confirmDelete($id)
    {
        $this->confirmDeleteId = $id;
    }

    public function cancelDelete()
    {
        $this->confirmDeleteId = null;
    }

    public function destroy()
    {
        $pevaluacion = Pevaluacion::withCount('activities')
            ->findOrFail($this->confirmDeleteId);

        if ($pevaluacion->activities_count > 0) {
            $this->notification()->error(
                title: 'No se puede eliminar',
                description: "La asignación tiene {$pevaluacion->activities_count} actividad(es) registrada(s). Elimínelas primero."
            );
            $this->cancelDelete();

            return;
        }

        $pevaluacion->delete();
        $this->cancelDelete();

        $this->notification()->success(
            title: 'Carga Académica Eliminada',
            description: 'La asignación se eliminó correctamente.'
        );
    }

    // ─── PREVIEW ────────────────────────────────────────────────

    public function showPreview($id)
    {
        $this->previewPevaluacion = Pevaluacion::with([
            'profesor', 'lapso', 'seccion', 'pensum.asignatura', 'pensum.pestudio',
            'pensum.grado', 'escala', 'grupoEstable',
        ])
            ->withCount('activities')
            ->findOrFail($id);
        $this->previewMode = true;
    }

    public function closePreview()
    {
        $this->previewMode = false;
        $this->previewPevaluacion = null;
    }

    // ─── WIZARD: RÉPLICA DE CARGA ACADÉMICA ─────────────────────

    public function openReplicateWizard(): void
    {
        $this->close();
        $this->resetValidation();

        $this->repStep = 1;
        $this->repFromLapsoId = $this->lapsos->has(1) ? 1 : (int) ($this->lapsos->keys()->first() ?? 1);
        $this->repToLapsoId = $this->lapsos->has(2) ? 2 : (int) ($this->lapsos->keys()->skip(1)->first() ?? 2);
        $this->repPestudioId = $this->filter_pestudio ?: '';
        $this->repGradoId = $this->filter_grado ?: '';
        $this->repSeccionId = $this->filter_seccion ?: '';
        $this->repProfesorId = $this->filter_profesor ?: '';

        $this->repGrados = $this->repPestudioId
            ? Grado::where('pestudio_id', $this->repPestudioId)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray()
            : [];

        $this->repSecciones = ($this->repPestudioId && $this->repGradoId)
            ? Seccion::where('grado_id', $this->repGradoId)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray()
            : [];

        $this->repOnlyPlanningModule = true;
        $this->repOnlyActivePensum = true;
        $this->repOnlyActiveChain = true;
        $this->repCopyObjetivo = false;
        $this->repCopyDescription = false;
        $this->repCopyObservations = false;
        $this->repCopyCategory = false;
        $this->repOnConflict = PevaluacionReplicateService::CONFLICT_SKIP;
        $this->repPreview = null;
        $this->repPreviewError = null;
        $this->repSelectedIds = [];
        $this->repConfirm = false;
        $this->repResult = null;
        $this->modeReplicate = true;
    }

    public function closeReplicateWizard(): void
    {
        $this->modeReplicate = false;
        $this->repPreview = null;
        $this->repPreviewError = null;
        $this->repResult = null;
        $this->repConfirm = false;
        $this->resetValidation();
    }

    public function updatedRepPestudioId($value): void
    {
        $this->repGradoId = '';
        $this->repSeccionId = '';
        $this->repSecciones = [];

        if ($value) {
            $this->repGrados = Grado::where('pestudio_id', $value)
                ->where('status_active', 'true')
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->repGrados = [];
        }
    }

    public function updatedRepGradoId($value): void
    {
        $this->repSeccionId = '';

        if ($value && $this->repPestudioId) {
            $this->repSecciones = Seccion::where('grado_id', $value)
                ->where('status_active', true)
                ->orderBy('name')
                ->get()
                ->pluck('full_name', 'id')
                ->toArray();
        } else {
            $this->repSecciones = [];
        }
    }

    public function repGoToStep(int $step): void
    {
        $this->resetValidation();

        if ($step < 1 || $step > 4) {
            return;
        }

        if ($step === 2 && ! $this->validateReplicateStepOne()) {
            return;
        }

        if ($step === 3) {
            $this->loadReplicatePreview(app(PevaluacionReplicateService::class));

            return;
        }

        if ($step === 4 && $this->repResult === null) {
            return;
        }

        $this->repStep = $step;
    }

    public function loadReplicatePreview(PevaluacionReplicateService $service): void
    {
        $this->resetValidation();

        if (! $this->validateReplicateStepOne()) {
            $this->repStep = 1;

            return;
        }

        $this->repPreviewError = null;
        $this->repConfirm = false;

        try {
            $preview = $service->preview($this->buildReplicateOptions());
        } catch (\InvalidArgumentException $e) {
            $this->repPreview = null;
            $this->repPreviewError = $e->getMessage();
            $this->repStep = 3;

            return;
        }

        $toCreateRows = $preview['toCreate']->map(fn (Pevaluacion $p) => [
            'id' => (int) $p->id,
            'action' => 'create',
            'label' => $service->formatLabel($p),
            'profesor' => $p->profesor?->full_name ?? '—',
            'pestudio' => $p->pensum?->pestudio?->name ?? '—',
        ])->values()->all();

        $toUpdateRows = $preview['toUpdate']->map(fn (array $pair) => [
            'id' => (int) $pair['source']->id,
            'target_id' => (int) $pair['target']->id,
            'action' => 'update',
            'label' => $service->formatLabel($pair['source']),
            'profesor' => $pair['source']->profesor?->full_name ?? '—',
            'old_profesor' => $pair['target']->profesor?->full_name ?? '—',
            'pestudio' => $pair['source']->pensum?->pestudio?->name ?? '—',
        ])->values()->all();

        $skippedRows = $preview['skipped']->map(fn (array $item) => [
            'id' => (int) $item['source']->id,
            'target_id' => (int) $item['target']->id,
            'label' => $service->formatLabel($item['source']),
            'profesor' => $item['source']->profesor?->full_name ?? '—',
            'reason' => $item['reason'],
        ])->values()->all();

        $this->repPreview = [
            'from_lapso_id' => (int) $preview['fromLapso']->id,
            'from_lapso_name' => $preview['fromLapso']->full_name,
            'to_lapso_id' => (int) $preview['toLapso']->id,
            'to_lapso_name' => $preview['toLapso']->full_name,
            'total_source' => (int) $preview['totalSource'],
            'to_create' => $toCreateRows,
            'to_update' => $toUpdateRows,
            'skipped' => $skippedRows,
            'by_pestudio' => $preview['byPestudio'],
        ];

        $this->repSelectedIds = array_merge(
            array_column($toCreateRows, 'id'),
            array_column($toUpdateRows, 'id')
        );

        $this->repStep = 3;
    }

    public function repSelectAll(): void
    {
        if (! $this->repPreview) {
            return;
        }

        $this->repSelectedIds = array_merge(
            array_column($this->repPreview['to_create'], 'id'),
            array_column($this->repPreview['to_update'], 'id')
        );
    }

    public function repDeselectAll(): void
    {
        $this->repSelectedIds = [];
    }

    public function runReplicate(PevaluacionReplicateService $service): void
    {
        $this->resetValidation();

        if (! $this->repConfirm) {
            $this->addError('repConfirm', 'Debes confirmar que deseas ejecutar la réplica de carga académica.');

            return;
        }

        if (empty($this->repSelectedIds)) {
            $this->addError('repSelectedIds', 'Selecciona al menos una carga académica para replicar o actualizar.');

            return;
        }

        try {
            $options = $this->buildReplicateOptions();
            $options['selected_ids'] = array_map('intval', $this->repSelectedIds);

            $result = $service->replicate($options);
        } catch (\Throwable $e) {
            $this->repPreviewError = $e->getMessage();

            return;
        }

        $this->repResult = [
            'from_lapso_name' => $result['fromLapso']->full_name,
            'to_lapso_id' => (int) $result['toLapso']->id,
            'to_lapso_name' => $result['toLapso']->full_name,
            'total_source' => (int) $result['totalSource'],
            'created' => (int) $result['created'],
            'updated' => (int) $result['updated'],
            'skipped' => (int) $result['skipped'],
            'details' => $result['details'],
        ];

        $this->repStep = 4;

        $this->notification()->success(
            title: 'Réplica Completada',
            description: "Creadas: {$result['created']} · Actualizadas: {$result['updated']} · Omitidas: {$result['skipped']}."
        );
    }

    public function viewReplicatedTargetLapso(): void
    {
        if ($this->repResult && ! empty($this->repResult['to_lapso_id'])) {
            $this->filter_lapso = (string) $this->repResult['to_lapso_id'];
            $this->resetPage();
        }

        $this->closeReplicateWizard();
    }

    private function validateReplicateStepOne(): bool
    {
        if (! $this->repFromLapsoId || ! $this->repToLapsoId) {
            $this->addError('repFromLapsoId', 'Debes seleccionar tanto el momento origen como el destino.');

            return false;
        }

        if ((int) $this->repFromLapsoId === (int) $this->repToLapsoId) {
            $this->addError('repToLapsoId', 'El momento destino debe ser distinto al momento origen.');

            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReplicateOptions(): array
    {
        return [
            'from_lapso_id' => (int) $this->repFromLapsoId,
            'to_lapso_id' => (int) $this->repToLapsoId,
            'pestudio_id' => $this->repPestudioId ?: null,
            'grado_id' => $this->repGradoId ?: null,
            'seccion_id' => $this->repSeccionId ?: null,
            'profesor_id' => $this->repProfesorId ?: null,
            'only_planning_module' => $this->repOnlyPlanningModule,
            'only_active_pensum' => $this->repOnlyActivePensum,
            'only_active_chain' => $this->repOnlyActiveChain,
            'copy_objetivo' => $this->repCopyObjetivo,
            'copy_description' => $this->repCopyDescription,
            'copy_observations' => $this->repCopyObservations,
            'copy_category' => $this->repCopyCategory,
            'on_conflict' => $this->repOnConflict,
        ];
    }

    // ─── HELPERS ──────────────────────────────────────────────────

    public function resetFilters()
    {
        $this->reset([
            'search', 'filter_pestudio', 'filter_profesor',
            'filter_grado', 'filter_seccion', 'filter_asignatura', 'filter_lapso',
            'filter_pensum_status',
            'filter_grados', 'filter_secciones', 'filter_asignaturas',
        ]);
    }

    public function close()
    {
        $this->modeForm = false;
        $this->previewMode = false;
        $this->modeReplicate = false;
    }

    #[Layout('planning.layouts.app')]
    public function layout() {}
}
