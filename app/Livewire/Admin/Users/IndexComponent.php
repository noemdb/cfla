<?php

namespace App\Livewire\Admin\Users;

use App\Models\sys\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

class IndexComponent extends Component
{
    use WireUiActions, WithPagination;

    public $modeIndex = true;

    public $modeForm = false;

    public $isEditing = false;

    public $user_id;

    // ─── Form fields ───────────────────────────────────────────
    public $username;

    public $email;

    public $password;

    public $is_active = 'enable';

    // Role flags
    public $is_admin = false;

    public $is_diagnostic = false;

    public $is_planner = false;

    public $is_profesor = false;

    /** Acceso al módulo de Educación Inicial (pestudio 6). Blueprint inicial · D2/F1. */
    public $is_inicial = false;

    /** Seguimiento de Educación Inicial, solo lectura. Blueprint inicial · doc 11 · F1. */
    public $is_inicial_manager = false;

    public $is_leadership = false;

    public $is_coordinacion = false;

    public $is_director = false;

    public $is_student = false;

    /** PLAN-ASISTENCIA-001 · Fase 1. Solo administradores pueden concederlo. */
    public $is_attendance = false;

    // Profile fields
    public $firstname;

    public $lastname;

    public $card_number;

    // ─── Attendance fields (tab "Asistencia") ──────────────────
    /** Identificador del trabajador (columna `users.work_id`). */
    public $work_id;

    /** Número de tarjeta de marcaje (columna `users.card_id`). */
    public $card_id;

    /** Identificador biométrico del trabajador (columna `users.ident`). */
    public $ident;

    /** Cédula de identidad (columna `users.number_id`). */
    public $number_id;

    // ─── UI: pestaña activa del formulario ─────────────────────
    public $formTab = 'general';

    // ─── Filters, pagination & sorting ─────────────────────────
    public $search = '';

    public $filter_role = '';

    public $paginate = 15;

    public $sortField = 'id';

    public $sortDirection = 'desc';

    // ─── Delete confirmation ───────────────────────────────────
    public $confirmDeleteId = null;

    protected function rules()
    {
        $rules = [
            'username' => 'required|string|max:150',
            'email' => [
                'required',
                'email',
                'max:255',
                $this->isEditing ? "unique:users,email,{$this->user_id}" : 'unique:users,email',
            ],
            'password' => $this->isEditing ? 'nullable|string|min:6' : 'required|string|min:6',
            'is_active' => 'required|in:enable,disable',
            'is_admin' => 'boolean',
            'is_diagnostic' => 'boolean',
            'is_planner' => 'boolean',
            'is_profesor' => 'boolean',
            'is_inicial' => 'boolean',
            'is_inicial_manager' => 'boolean',
            'is_leadership' => 'boolean',
            'is_coordinacion' => 'boolean',
            'is_director' => 'boolean',
            'is_student' => 'boolean',
            'is_attendance' => 'boolean',
            'firstname' => 'nullable|string|max:100',
            'lastname' => 'nullable|string|max:100',
            'card_number' => 'nullable|string|max:20',
            'work_id' => 'nullable|integer|min:0',
            'card_id' => 'nullable|string|max:191',
            'ident' => 'nullable|string|max:191',
            'number_id' => 'nullable|string|max:191',
        ];

        return $rules;
    }

    protected $validationAttributes = [
        'username' => 'nombre de usuario',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'is_active' => 'activo',
        'is_admin' => 'administrador',
        'is_diagnostic' => 'diagnóstico',
        'is_planner' => 'planificador',
        'is_profesor' => 'profesor',
        'is_inicial' => 'educación inicial',
        'is_inicial_manager' => 'seguimiento inicial',
        'is_leadership' => 'jefe de área',
        'is_coordinacion' => 'coordinación',
        'is_director' => 'dirección',
        'is_student' => 'estudiante',
        'is_attendance' => 'acceso a asistencia',
        'firstname' => 'nombre',
        'lastname' => 'apellido',
        'card_number' => 'cédula',
        'work_id' => 'identificador de trabajador',
        'card_id' => 'número de tarjeta',
        'ident' => 'identificador biométrico',
        'number_id' => 'cédula de identidad',
    ];

    public function render()
    {
        $query = User::query()->with('profile');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('username', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('number_id', 'like', "%{$this->search}%")
                    ->orWhereHas('profile', function ($p) {
                        $p->where('firstname', 'like', "%{$this->search}%")
                            ->orWhere('lastname', 'like', "%{$this->search}%");
                    });
            });
        }

        // `users.is_inicial` nace con la migración
        // `add_is_inicial_to_users_table` (YA APLICADA en s2627). El guarda se
        // mantiene para entornos que aún no la tengan: filtrar por ese flag
        // antes de aplicarla revienta con "Unknown column", así que se degrada
        // a "sin resultados" en vez de tumbar el listado de usuarios.
        $tieneIsInicial = Schema::hasColumn('users', 'is_inicial');
        // Blueprint inicial · doc 11 · F1: mismo guard defensivo que is_inicial.
        $tieneIsInicialManager = Schema::hasColumn('users', 'is_inicial_manager');

        // Filter by role
        if ($this->filter_role === 'admin') {
            $query->where('is_admin', true);
        } elseif ($this->filter_role === 'diagnostic') {
            $query->where('is_diagnostic', true);
        } elseif ($this->filter_role === 'planner') {
            $query->where('is_planner', true);
        } elseif ($this->filter_role === 'profesor') {
            $query->where('is_profesor', true);
        } elseif ($this->filter_role === 'inicial') {
            $tieneIsInicial
                ? $query->where('is_inicial', true)
                : $query->whereRaw('1 = 0');
        } elseif ($this->filter_role === 'inicial_manager') {
            $tieneIsInicialManager
                ? $query->where('is_inicial_manager', true)
                : $query->whereRaw('1 = 0');
        } elseif ($this->filter_role === 'leadership') {
            $query->where('is_leadership', true);
        } elseif ($this->filter_role === 'coordinacion') {
            $query->where('is_coordinacion', true);
        } elseif ($this->filter_role === 'director') {
            $query->where('is_director', true);
        } elseif ($this->filter_role === 'student') {
            $query->where('is_student', true);
        } elseif ($this->filter_role === 'standard') {
            $query->where('is_admin', false)
                ->where('is_diagnostic', false)
                ->where('is_planner', false)
                ->where('is_profesor', false)
                ->where('is_leadership', false)
                ->where('is_coordinacion', false)
                ->where('is_director', false)
                ->where('is_student', false);

            // Sin la columna, ningún usuario puede "ser solo estándar por
            // no ser docente de Inicial" porque el flag no existe todavía.
            $tieneIsInicial
                ? $query->where('is_inicial', false)
                : $query->whereRaw('1 = 1');

            $tieneIsInicialManager
                ? $query->where('is_inicial_manager', false)
                : $query->whereRaw('1 = 1');
        }

        if (in_array($this->sortField, ['id', 'username', 'email', 'is_active'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->orderBy('id', $this->sortDirection);
        }

        $users = $query->paginate($this->paginate);

        // La concesión del flag de asistencia es privilegio exclusivo de admin.
        $canManageAttendanceAccess = (bool) (auth()->user()?->is_admin ?? false);

        $roleOptions = [
            '' => 'Todos los roles',
            'admin' => 'Administrador',
            'diagnostic' => 'Diagnóstico',
            'planner' => 'Planificación',
            'profesor' => 'Profesor',
            'inicial' => 'Educación Inicial',
            'inicial_manager' => 'Seguimiento Inicial',
            'leadership' => 'Jefe de Área',
            'coordinacion' => 'Coordinación',
            'director' => 'Dirección',
            'student' => 'Estudiante',
            'standard' => 'Usuario Estándar',
        ];

        return view('livewire.admin.users.index-component', [
            'users' => $users,
            'roleOptions' => $roleOptions,
            'canManageAttendanceAccess' => $canManageAttendanceAccess,
        ]);
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterRole()
    {
        $this->resetPage();
    }

    public function updatingPaginate()
    {
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function create()
    {
        $this->resetForm();
        $this->isEditing = false;
        $this->user_id = null;
        $this->formTab = 'general';
        $this->modeForm = true;
    }

    public function edit($id)
    {
        $user = User::with('profile')->findOrFail($id);

        // Meta-auditoría: consulta de registro sensible (Spec BINNACLE-001, §9.2).
        // Restringido por allowlist config/binnacle.php#viewed_models.
        \App\Services\Binnacle::logView($user);

        $this->user_id = $user->id;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->is_active = $user->is_active;
        $this->is_admin = (bool) $user->is_admin;
        $this->is_diagnostic = (bool) $user->is_diagnostic;
        $this->is_planner = (bool) $user->is_planner;
        $this->is_profesor = (bool) $user->is_profesor;
        // Blueprint inicial F1. `isInicial()` lee el atributo crudo y tolera
        // que la columna no exista todavía (entornos sin la migración).
        $this->is_inicial = (bool) $user->isInicial();
        // Blueprint inicial · doc 11 · F1. tolera que la columna no exista.
        $this->is_inicial_manager = $user->isInicialManager();
        $this->is_leadership = (bool) ($user->is_leadership ?? false);
        $this->is_coordinacion = (bool) ($user->is_coordinacion ?? false);
        $this->is_director = (bool) ($user->is_director ?? false);
        $this->is_student = (bool) ($user->is_student ?? false);
        $this->is_attendance = $user->isAttendance();

        if ($user->profile) {
            $this->firstname = $user->profile->firstname;
            $this->lastname = $user->profile->lastname;
            $this->card_number = $user->profile->card_number;
        }

        // Datos de asistencia (columnas propias de `users`).
        $this->work_id = $user->work_id;
        $this->card_id = $user->card_id;
        $this->ident = $user->ident;
        $this->number_id = $user->number_id;

        $this->formTab = 'general';
        $this->isEditing = true;
        $this->modeForm = true;
    }

    /** Cambia la pestaña activa del formulario sin recargar la página. */
    public function setFormTab($tab)
    {
        $this->formTab = in_array($tab, ['general', 'asistencia'], true) ? $tab : 'general';
    }

    public function save()
    {
        // PLAN-ASISTENCIA-001 · Fase 1: el flag de asistencia solo puede ser
        // concedido o revocado por un administrador. Se fuerza su valor antes
        // de validar para que una manipulación de la petición Livewire no lo
        // modifique siquiera cuando el switch está oculto en la UI.
        $canGrantAttendance = (bool) (auth()->user()?->is_admin ?? false);
        $attendanceBefore = false;
        if ($this->isEditing && Schema::hasColumn('users', 'is_attendance')) {
            $attendanceBefore = (bool) User::whereKey($this->user_id)->value('is_attendance');
        }

        if (! $canGrantAttendance) {
            $this->is_attendance = $this->isEditing ? $attendanceBefore : false;
        }

        try {
            $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Si el error está en un campo del tab "Asistencia", abrimos ese
            // tab para que el mensaje sea visible (y viceversa).
            $firstField = array_key_first($e->errors());
            $this->formTab = in_array($firstField, ['work_id', 'card_id', 'ident', 'number_id'], true)
                ? 'asistencia'
                : 'general';

            throw $e;
        }

        // Separación de funciones (doc 11 · ADR-11.2): el perfil de
        // seguimiento es de solo lectura y no debe acumular el CRUD docente.
        // Se rechaza la combinación en la UI; el middleware ya prioriza el
        // flag manager si existiera data heredada.
        if ($this->is_inicial && $this->is_inicial_manager) {
            $this->formTab = 'general';
            $this->addError(
                'is_inicial_manager',
                'Un usuario no puede ser docente de Inicial y gestor de seguimiento a la vez.'
            );

            return;
        }

        try {
            DB::beginTransaction();

            $userData = [
                'username' => $this->username,
                'email' => $this->email,
                'is_admin' => $this->is_admin ? 1 : 0,
                'is_diagnostic' => $this->is_diagnostic ? 1 : 0,
                'is_planner' => $this->is_planner ? 1 : 0,
                'is_profesor' => $this->is_profesor ? 1 : 0,
                'is_leadership' => $this->is_leadership ? 1 : 0,
                'is_coordinacion' => $this->is_coordinacion ? 1 : 0,
                'is_director' => $this->is_director ? 1 : 0,
                'is_student' => $this->is_student ? 1 : 0,
                'is_active' => $this->is_active,
                // Datos de asistencia (pestaña "Asistencia").
                'work_id' => $this->work_id === '' || $this->work_id === null ? null : (int) $this->work_id,
                'card_id' => $this->card_id !== '' ? $this->card_id : null,
                'ident' => $this->ident !== '' ? $this->ident : null,
                'number_id' => $this->number_id !== '' ? $this->number_id : null,
            ];

            // La columna `is_inicial` nace con la migración
            // `add_is_inicial_to_users_table` (YA APLICADA en s2627). Incluirla
            // a ciegas haría fallar TODO el guardado de usuarios con un
            // "Unknown column", así que solo se escribe si la columna existe:
            // así el mismo código sirve para entornos que aún no la tengan.
            if (Schema::hasColumn('users', 'is_inicial')) {
                $userData['is_inicial'] = $this->is_inicial ? 1 : 0;
            }

            // doc 11 · F1: mismo guard defensivo que is_inicial.
            if (Schema::hasColumn('users', 'is_inicial_manager')) {
                $userData['is_inicial_manager'] = $this->is_inicial_manager ? 1 : 0;
            }

            // PLAN-ASISTENCIA-001 · Fase 1: solo admin escribe el flag.
            if ($canGrantAttendance && Schema::hasColumn('users', 'is_attendance')) {
                $userData['is_attendance'] = $this->is_attendance ? 1 : 0;
            }

            if ($this->isEditing) {
                $user = User::findOrFail($this->user_id);
                $user->update($userData);

                if (! empty($this->password)) {
                    $user->update(['password' => bcrypt($this->password)]);
                }

                $this->notification()->success(
                    title: 'Usuario Actualizado',
                    description: "El usuario {$user->username} se actualizó correctamente."
                );
            } else {
                $userData['password'] = bcrypt($this->password);
                $user = User::create($userData);

                $this->notification()->success(
                    title: 'Usuario Creado',
                    description: "El usuario {$user->username} se creó correctamente."
                );
            }

            // Create or update profile
            if ($this->firstname || $this->lastname || $this->card_number) {
                Profile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'firstname' => mb_strtoupper($this->firstname ?? ''),
                        'lastname' => mb_strtoupper($this->lastname ?? ''),
                        'card_number' => $this->card_number,
                    ]
                );
            }

            DB::commit();

            if ($canGrantAttendance && $this->isEditing && $attendanceBefore !== (bool) $this->is_attendance) {
                \App\Services\Binnacle::log('attendance_access_changed', [
                    'category' => 'security',
                    'severity' => 'warning',
                    'title' => 'Permiso de asistencia modificado',
                    'description' => sprintf(
                        'Acceso al módulo de asistencia %s para %s',
                        $this->is_attendance ? 'concedido' : 'revocado',
                        $user->username
                    ),
                    'subject' => $user,
                    'metadata' => [
                        'before' => $attendanceBefore,
                        'after' => (bool) $this->is_attendance,
                        'actor_id' => auth()->id(),
                    ],
                ]);
            }

            $this->modeForm = false;
            $this->modeIndex = true;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->notification()->error(
                title: 'Error',
                description: 'Ocurrió un error al guardar: '.$e->getMessage()
            );
        }
    }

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
        $user = User::findOrFail($this->confirmDeleteId);

        if ($user->id === auth()->id()) {
            $this->notification()->error(
                title: 'No puedes eliminarte',
                description: 'No puedes eliminar tu propio usuario.'
            );
            $this->cancelDelete();

            return;
        }

        $user->delete();

        $this->cancelDelete();

        $this->notification()->success(
            title: 'Usuario Eliminado',
            description: 'El usuario se eliminó correctamente.'
        );
    }

    public function resetForm()
    {
        $this->reset([
            'username', 'email', 'password',
            'is_admin', 'is_diagnostic', 'is_planner', 'is_profesor', 'is_inicial', 'is_inicial_manager', 'is_leadership', 'is_coordinacion', 'is_director', 'is_student', 'is_attendance',
            'firstname', 'lastname', 'card_number',
            'work_id', 'card_id', 'ident', 'number_id',
        ]);
        $this->is_active = 'enable';
        $this->formTab = 'general';
    }

    #[Layout('layouts.dashboard')]
    public function layout() {}
}
