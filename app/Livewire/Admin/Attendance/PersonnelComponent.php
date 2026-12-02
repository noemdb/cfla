<?php

namespace App\Livewire\Admin\Attendance;

use App\Models\app\Entity\AssitSchedule;
use App\Models\sys\Cargo;
use App\Models\sys\Rol;
use App\Models\User;
use App\Services\Binnacle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PLAN-ASISTENCIA-001 · Gestión de personal del módulo de asistencia.
 *
 * CRUD sin borrados físicos de: trabajadores (solo campos de asistencia),
 * sus perfiles, roles laborales hábiles y catálogo de cargos.
 */
class PersonnelComponent extends Component
{
    use WithPagination;

    private const AREAS = [
        'SISTEMA', 'DIRECCION', 'AUTORIDAD', 'ADMINISTRACION', 'CONTROL ESTUDIO',
        'PROFESORADO', 'ESTUDIANTIL', 'REPRESENTANTE', 'ACADEMICO',
        'ADMINISTRATIVO', 'BIENESTAR', 'EVALUACION', 'PROYECTO', 'CONOCIMIENTO',
    ];

    public string $tab = 'workers';

    public string $search = '';

    public int $paginate = 15;

    // ── Trabajadores ─────────────────────────────────────────────
    public ?int $workerId = null;

    /** Un usuario is_profesor no se puede modificar desde este módulo. */
    public bool $workerReadOnly = false;

    public ?string $username = null;

    public ?string $work_id = null;

    public ?string $card_id = null;

    public ?string $ident = null;

    public ?string $number_id = null;

    public ?int $worker_order = null;

    public string $is_active = 'enable';

    /** Flags de empleado. Solo administradores pueden modificarlos. is_profesor NO se asigna aquí. */
    public bool $is_inicial = false;

    public bool $is_inicial_manager = false;

    public bool $is_coordinacion = false;

    public bool $is_leadership = false;

    public bool $is_director = false;

    public bool $is_attendance = false;

    // ── Roles ────────────────────────────────────────────────────
    public ?int $roleId = null;

    public bool $roleReadOnly = false;

    public ?int $roleUserId = null;

    public string $roleArea = 'ADMINISTRACION';

    public string $roleName = 'ASISTENTE';

    public ?int $roleCargoId = null;

    public string $roleGroup = 'imployeds';

    public ?int $roleScheduleId = null;

    public ?string $roleFinicial = null;

    public ?string $roleFfinal = null;

    public bool $roleStatusSchedule = true;

    // ── Cargos ───────────────────────────────────────────────────
    public ?int $cargoId = null;

    public ?string $cargoName = null;

    public ?string $cargoDescripcion = null;

    public ?string $cargoObservation = null;

    public string $cargoStatus = 'true';

    public function mount(): void
    {
        Gate::authorize('manage-attendance');
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function updatedSearch(): void
    {
        $this->resetAllPages();
    }

    public function updatedTab(): void
    {
        $this->resetAllPages();
    }

    public function updatedPaginate(): void
    {
        $this->resetAllPages();
    }

    /**
     * Cada tabla usa un paginador con nombre distinto; resetPage() sin
     * argumentos solo afecta al paginador "page", por lo que había que
     * reiniciar los tres explícitamente al cambiar búsqueda, tab o tamaño.
     */
    private function resetAllPages(): void
    {
        $this->resetPage('workersPage');
        $this->resetPage('rolesPage');
        $this->resetPage('cargosPage');
    }

    public function render()
    {
        $search = trim($this->search);

        $workers = User::query()
            ->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
            ->where('users.is_admin', false)
            ->whereNotNull('users.work_id')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('users.username', 'like', "%{$search}%")
                        ->orWhere('users.work_id', 'like', "%{$search}%")
                        ->orWhere('users.number_id', 'like', "%{$search}%")
                        ->orWhere('profiles.firstname', 'like', "%{$search}%")
                        ->orWhere('profiles.lastname', 'like', "%{$search}%");
                });
            })
            ->select('users.*')
            ->orderBy('users.id')
            ->paginate($this->paginate, ['*'], 'workersPage');

        $roles = Rol::query()
            ->join('users', 'users.id', '=', 'rols.user_id')
            ->where(function ($q): void {
                $q->where('rols.group', 'imployeds')->orWhere('rols.status_schedule', true);
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('users.username', 'like', "%{$search}%")
                        ->orWhere('users.work_id', 'like', "%{$search}%");
                });
            })
            ->select('rols.*', 'users.username as worker_username', 'users.work_id as worker_work_id')
            ->orderBy('rols.id')
            ->paginate($this->paginate, ['*'], 'rolesPage');

        $cargos = Cargo::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($this->paginate, ['*'], 'cargosPage');

        return view('livewire.admin.attendance.personnel-component', [
            'workers' => $workers,
            'roles' => $roles,
            'cargos' => $cargos,
            'areas' => array_combine(self::AREAS, self::AREAS),
            'roleNames' => (function (): array {
                $names = ['DIRECTOR', 'COORDINADOR', 'SUPERVISOR', 'PROFESOR', 'ASISTENTE', 'PERSONAL', 'USUARIO'];

                return array_combine($names, $names);
            })(),
            'groups' => [
                'imployeds' => 'Empleados',
                'adviders' => 'Asesores',
                'collaborators' => 'Colaboradores',
            ],
            'schedules' => AssitSchedule::options(),
            'cargoOptions' => Cargo::options(),
            'canEditFlags' => (bool) (auth()->user()?->is_admin ?? false),
            'professorIds' => User::query()->where('is_profesor', true)->pluck('id')->all(),
        ]);
    }

    // ── Trabajadores ─────────────────────────────────────────────

    public function newWorker(): void
    {
        $this->resetWorkerForm();
    }

    public function editWorker(int $id): void
    {
        $user = User::with('profile')->findOrFail($id);

        $this->workerId = $user->id;
        $this->workerReadOnly = $this->isProfessor($user->id);
        $this->username = $user->username;
        $this->work_id = $user->work_id !== null ? (string) $user->work_id : null;
        $this->card_id = $user->card_id;
        $this->ident = $user->ident;
        $this->number_id = $user->number_id;
        $this->worker_order = $user->worker_order !== null ? (int) $user->worker_order : null;
        $this->is_active = $user->is_active;

        $attributes = $user->getAttributes();
        $this->is_inicial = (bool) ($attributes['is_inicial'] ?? false);
        $this->is_inicial_manager = (bool) ($attributes['is_inicial_manager'] ?? false);
        $this->is_coordinacion = (bool) ($attributes['is_coordinacion'] ?? false);
        $this->is_leadership = (bool) ($attributes['is_leadership'] ?? false);
        $this->is_director = (bool) ($attributes['is_director'] ?? false);
        $this->is_attendance = $user->isAttendance();
    }

    public function saveWorker(): void
    {
        $id = $this->workerId;

        // Regla del módulo: los docentes son de solo lectura aquí y el rol
        // de docente nunca se asigna desde esta pantalla.
        if ($id && $this->isProfessor($id)) {
            $this->workerReadOnly = true;
            $this->addError('username', 'El registro de este docente es de solo lectura en el módulo de asistencia.');

            return;
        }

        $this->validate([
            'username' => 'required|string|max:150|unique:users,username'.($id ? ','.$id : ''),
            'work_id' => 'nullable|integer|min:1|unique:users,work_id'.($id ? ','.$id : ''),
            'card_id' => 'nullable|string|max:191|unique:users,card_id'.($id ? ','.$id : ''),
            'ident' => 'nullable|string|max:191|unique:users,ident'.($id ? ','.$id : ''),
            'number_id' => 'nullable|string|max:191|unique:users,number_id'.($id ? ','.$id : ''),
            'worker_order' => 'nullable|integer|min:1|max:65535',
            'is_active' => 'required|in:enable,disable',
            'is_inicial' => 'boolean',
            'is_inicial_manager' => 'boolean',
            'is_coordinacion' => 'boolean',
            'is_leadership' => 'boolean',
            'is_director' => 'boolean',
            'is_attendance' => 'boolean',
        ]);

        $canEditFlags = (bool) (auth()->user()?->is_admin ?? false);

        // Un usuario con is_attendance NO puede alterar los flags globales:
        // se fuerzan a los valores actuales antes de persistir.
        if (! $canEditFlags && $id) {
            $current = User::findOrFail($id);
            $attributes = $current->getAttributes();
            $this->is_inicial = (bool) ($attributes['is_inicial'] ?? false);
            $this->is_inicial_manager = (bool) ($attributes['is_inicial_manager'] ?? false);
            $this->is_coordinacion = (bool) ($attributes['is_coordinacion'] ?? false);
            $this->is_leadership = (bool) ($attributes['is_leadership'] ?? false);
            $this->is_director = (bool) ($attributes['is_director'] ?? false);
            $this->is_attendance = $current->isAttendance();
        }

        $previousFlag = $id ? (bool) User::whereKey($id)->value('is_attendance') : false;

        $data = [
            'username' => $this->username,
            'work_id' => $this->work_id !== null && $this->work_id !== '' ? (int) $this->work_id : null,
            'card_id' => $this->card_id !== '' ? $this->card_id : null,
            'ident' => $this->ident !== '' ? $this->ident : null,
            'number_id' => $this->number_id !== '' ? $this->number_id : null,
            'worker_order' => $this->worker_order,
            'is_active' => $this->is_active,
        ];

        if ($canEditFlags) {
            $data = array_merge($data, [
                'is_inicial' => $this->is_inicial,
                'is_inicial_manager' => $this->is_inicial_manager,
                'is_coordinacion' => $this->is_coordinacion,
                'is_leadership' => $this->is_leadership,
                'is_director' => $this->is_director,
                'is_attendance' => $this->is_attendance,
            ]);
        }

        DB::transaction(function () use ($id, $data): void {
            if ($id) {
                User::findOrFail($id)->update($data);

                return;
            }

            // La contraseña no se pide: se genera una aleatoria y el
            // administrador puede restablecerla después desde el panel general.
            $data['password'] = bcrypt(Str::password(24));
            $user = User::create($data);
            $this->workerId = $user->id;
        });

        if ($canEditFlags && $id && $previousFlag !== $this->is_attendance) {
            Binnacle::log('attendance_access_changed', [
                'category' => 'security',
                'severity' => 'warning',
                'title' => 'Permiso de asistencia modificado',
                'description' => sprintf('Acceso %s para %s', $this->is_attendance ? 'concedido' : 'revocado', $this->username),
                'metadata' => [
                    'before' => $previousFlag,
                    'after' => $this->is_attendance,
                    'actor_id' => auth()->id(),
                ],
            ]);
        }

        session()->flash('operp_ok', 'Trabajador guardado correctamente.');
    }

    public function toggleWorkerActive(int $id): void
    {
        if ($id === auth()->id() || $this->isProfessor($id)) {
            return;
        }

        $user = User::findOrFail($id);
        $user->update(['is_active' => $user->is_active === 'enable' ? 'disable' : 'enable']);
    }

    private function resetWorkerForm(): void
    {
        $this->reset([
            'workerId', 'username', 'work_id', 'card_id', 'ident', 'number_id',
            'workerReadOnly', 'worker_order', 'is_active', 'is_inicial',
            'is_inicial_manager', 'is_coordinacion', 'is_leadership',
            'is_director', 'is_attendance',
        ]);
        $this->is_active = 'enable';
    }

    // ── Roles ────────────────────────────────────────────────────

    public function newRole(): void
    {
        $this->resetRoleForm();
    }

    public function editRole(int $id): void
    {
        $role = Rol::findOrFail($id);

        $this->roleId = $role->id;
        $this->roleReadOnly = $this->isProfessor($role->user_id);
        $this->roleUserId = $role->user_id;
        $this->roleArea = $role->area;
        $this->roleName = $role->rol;
        $this->roleCargoId = $role->cargo_id !== null ? (int) $role->cargo_id : null;
        $this->roleGroup = $role->group ?? 'imployeds';
        $this->roleScheduleId = $role->assit_schedule_id !== null ? (int) $role->assit_schedule_id : null;
        $this->roleFinicial = $role->finicial?->format('Y-m-d');
        $this->roleFfinal = $role->ffinal?->format('Y-m-d');
        $this->roleStatusSchedule = (bool) $role->status_schedule;
    }

    public function saveRole(): void
    {
        // Los docentes no se gestionan desde este módulo: no se les crea ni
        // se les modifica ningún rol aquí.
        $targetUserId = $this->roleId
            ? (int) Rol::findOrFail($this->roleId)->user_id
            : (int) $this->roleUserId;

        if ($targetUserId > 0 && $this->isProfessor($targetUserId)) {
            $this->roleReadOnly = true;
            $this->addError('roleUserId', 'El rol de un docente no se puede gestionar desde el módulo de asistencia.');

            return;
        }

        $this->validate([
            'roleUserId' => 'required|exists:users,id',
            'roleArea' => 'required|string|max:191',
            'roleName' => 'required|string|max:191',
            'roleCargoId' => 'nullable|exists:cargos,id',
            'roleGroup' => 'required|in:imployeds,adviders,collaborators',
            'roleScheduleId' => 'nullable|exists:assit_schedules,id',
            'roleFinicial' => 'required|date',
            'roleFfinal' => 'required|date|after_or_equal:roleFinicial',
            'roleStatusSchedule' => 'boolean',
        ]);

        $data = [
            'user_id' => $this->roleUserId,
            'area' => $this->roleArea,
            'rol' => $this->roleName,
            'cargo_id' => $this->roleCargoId,
            'group' => $this->roleGroup,
            'assit_schedule_id' => $this->roleScheduleId,
            'descripcion' => 'Gestionado desde el módulo de asistencia',
            'finicial' => $this->roleFinicial,
            'ffinal' => $this->roleFfinal,
            'status_schedule' => $this->roleStatusSchedule,
        ];

        if ($this->roleId) {
            Rol::findOrFail($this->roleId)->update($data);
        } else {
            Rol::create($data);
        }

        session()->flash('operp_ok', 'Rol guardado correctamente.');
        $this->resetRoleForm();
    }

    public function toggleRoleSchedule(int $id): void
    {
        $role = Rol::findOrFail($id);

        if ($this->isProfessor($role->user_id)) {
            return;
        }

        $role->update(['status_schedule' => ! $role->status_schedule]);
    }

    private function resetRoleForm(): void
    {
        $this->reset([
            'roleId', 'roleReadOnly', 'roleUserId', 'roleArea', 'roleName', 'roleCargoId',
            'roleGroup', 'roleScheduleId', 'roleFinicial', 'roleFfinal', 'roleStatusSchedule',
        ]);
        $this->roleArea = 'ADMINISTRACION';
        $this->roleName = 'ASISTENTE';
        $this->roleGroup = 'imployeds';
        $this->roleStatusSchedule = true;
    }

    // ── Cargos ───────────────────────────────────────────────────

    public function newCargo(): void
    {
        $this->resetCargoForm();
    }

    public function editCargo(int $id): void
    {
        $cargo = Cargo::findOrFail($id);

        $this->cargoId = $cargo->id;
        $this->cargoName = $cargo->name;
        $this->cargoDescripcion = $cargo->descripcion;
        $this->cargoObservation = $cargo->observation;
        $this->cargoStatus = $cargo->status;
    }

    public function saveCargo(): void
    {
        $this->validate([
            'cargoName' => 'required|string|max:191',
            'cargoDescripcion' => 'nullable|string|max:191',
            'cargoObservation' => 'nullable|string|max:191',
            'cargoStatus' => 'required|in:true,false',
        ]);

        $data = [
            'name' => $this->cargoName,
            'descripcion' => $this->cargoDescripcion,
            'observation' => $this->cargoObservation,
            'status' => $this->cargoStatus,
        ];

        if ($this->cargoId) {
            Cargo::findOrFail($this->cargoId)->update($data);
        } else {
            Cargo::create($data);
        }

        session()->flash('operp_ok', 'Cargo guardado correctamente.');
        $this->resetCargoForm();
    }

    public function toggleCargoStatus(int $id): void
    {
        $cargo = Cargo::findOrFail($id);
        $cargo->update(['status' => $cargo->status === 'true' ? 'false' : 'true']);
    }

    private function resetCargoForm(): void
    {
        $this->reset(['cargoId', 'cargoName', 'cargoDescripcion', 'cargoObservation']);
        $this->cargoStatus = 'true';
    }

    /**
     * Regla del módulo: is_profesor nunca se asigna aquí y convierte al
     * usuario en un registro de solo lectura para asistencia.
     */
    private function isProfessor(int $userId): bool
    {
        $attributes = User::whereKey($userId)->first()?->getAttributes() ?? [];

        return (bool) ($attributes['is_profesor'] ?? false);
    }
}
