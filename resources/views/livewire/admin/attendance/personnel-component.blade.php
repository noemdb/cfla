<div class="w-full px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Asistencia</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Gestión del personal</h1>
            <p class="mt-2 text-sm text-gray-400">Usuarios, perfiles, roles laborales y cargos vinculados al control de asistencia.</p>
        </div>
        <a href="{{ route('admon.attendance.index') }}" class="text-sm text-gray-400 hover:text-white">Volver</a>
    </div>

    @if (session('operp_ok'))
        <div class="mb-5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('operp_ok') }}</div>
    @endif

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex gap-1 rounded-lg border border-white/5 bg-gray-900/60 p-1">
            @foreach (['workers' => 'Trabajadores', 'roles' => 'Roles laborales', 'cargos' => 'Cargos'] as $key => $label)
                <button wire:click="$set('tab', '{{ $key }}')"
                    class="rounded-md px-3 py-2 text-xs font-semibold {{ $tab === $key ? 'bg-emerald-500/15 text-emerald-300' : 'text-gray-400 hover:text-white' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar por usuario, work ID o cédula..."
            class="rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white placeholder-gray-500">
    </div>

    {{-- ── Trabajadores ── --}}
    @if ($tab === 'workers')
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 overflow-x-auto rounded-xl border border-white/5 bg-gray-900/60">
                <table class="min-w-full text-left text-xs text-gray-300">
                    <thead class="bg-white/5 text-gray-400">
                        <tr>
                            <th class="px-3 py-2">N</th>
                            <th class="px-3 py-2">Usuario</th>
                            <th class="px-3 py-2">Nombre</th>
                            <th class="px-3 py-2">Work ID</th>
                            <th class="px-3 py-2">Cédula</th>
                            <th class="px-3 py-2">Orden</th>
                            <th class="px-3 py-2">Acceso</th>
                            <th class="px-3 py-2">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($workers as $worker)
                            <tr class="border-t border-white/5 {{ $workerId === $worker->id ? 'bg-emerald-500/10' : '' }}">
                                <td class="px-3 py-2">{{ $workers->firstItem() + $loop->index }}</td>
                                <td class="px-3 py-2">{{ $worker->username }}</td>
                                <td class="px-3 py-2">{{ $worker->profile?->fullname ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $worker->work_id ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $worker->number_id ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $worker->worker_order ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    @if ($worker->isAttendance())
                                        <span class="text-emerald-300">Asistencia</span>
                                    @elseif ($worker->is_admin)
                                        <span class="text-sky-300">Admin</span>
                                    @else
                                        <span class="text-gray-500">Sin acceso</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if (in_array($worker->id, $professorIds, true))
                                        <span class="text-amber-300">Solo lectura</span>
                                    @else
                                        <div class="flex gap-2">
                                            <button wire:click="editWorker({{ $worker->id }})" class="text-emerald-300 hover:text-emerald-200">Editar</button>
                                            <button wire:click="toggleWorkerActive({{ $worker->id }})" class="text-amber-300 hover:text-amber-200">
                                                {{ $worker->is_active === 'enable' ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-4 text-center text-gray-500">Sin resultados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <x-pagination-wrapper :paginator="$workers" />
            </div>

            <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-white">{{ $workerId ? 'Editar trabajador' : 'Nuevo trabajador' }}</h2>
                    <button wire:click="newWorker" class="text-xs text-emerald-300 hover:text-emerald-200">Nuevo</button>
                </div>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Usuario</label>
                        <input type="text" wire:model="username" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        @error('username') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Work ID</label>
                            <input type="number" wire:model="work_id" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('work_id') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Orden</label>
                            <input type="number" wire:model="worker_order" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('worker_order') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Tarjeta</label>
                            <input type="text" wire:model="card_id" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('card_id') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Ident. BIO</label>
                            <input type="text" wire:model="ident" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('ident') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Cédula</label>
                        <input type="text" wire:model="number_id" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        @error('number_id') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Estado</label>
                        <select wire:model="is_active" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            <option value="enable">Activo</option>
                            <option value="disable">Inactivo</option>
                        </select>
                    </div>
                    @if ($workerReadOnly)
                        <div class="rounded-lg border border-amber-500/20 bg-amber-500/5 px-3 py-2 text-xs text-amber-300">
                            Este docente es de solo lectura en el módulo de asistencia. Su rol se gestiona en el panel general de usuarios.
                        </div>
                    @endif

                    @if ($canEditFlags && ! $workerReadOnly)
                        <div class="rounded-lg border border-white/5 bg-white/5 p-3">
                            <p class="text-xs font-semibold text-gray-300 mb-2">Perfil de empleado</p>
                            <div class="grid grid-cols-2 gap-2 text-sm text-gray-300">
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_inicial" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Inicial</label>
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_inicial_manager" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Seguimiento Inicial</label>
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_coordinacion" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Coordinación</label>
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_leadership" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Jefatura</label>
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_director" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Dirección</label>
                                <label class="flex items-center gap-2 col-span-2"><input type="checkbox" wire:model="is_attendance" class="rounded bg-gray-700 border-gray-600 text-emerald-500"> Acceso al módulo de asistencia</label>
                            </div>
                        </div>
                    @endif
                    <button wire:click="saveWorker" @if ($workerReadOnly) disabled @endif class="w-full rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25 disabled:opacity-40">
                        Guardar trabajador
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Roles ── --}}
    @if ($tab === 'roles')
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 overflow-x-auto rounded-xl border border-white/5 bg-gray-900/60">
                <table class="min-w-full text-left text-xs text-gray-300">
                    <thead class="bg-white/5 text-gray-400">
                        <tr>
                            <th class="px-3 py-2">N</th>
                            <th class="px-3 py-2">Trabajador</th>
                            <th class="px-3 py-2">Área / Rol</th>
                            <th class="px-3 py-2">Cargo</th>
                            <th class="px-3 py-2">Horario</th>
                            <th class="px-3 py-2">Vigencia</th>
                            <th class="px-3 py-2">Asistencia</th>
                            <th class="px-3 py-2">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr class="border-t border-white/5 {{ $roleId === $role->id ? 'bg-emerald-500/10' : '' }}">
                                <td class="px-3 py-2">{{ $roles->firstItem() + $loop->index }}</td>
                                <td class="px-3 py-2">{{ $role->worker_username }} <span class="text-gray-500">({{ $role->worker_work_id }})</span></td>
                                <td class="px-3 py-2">{{ $role->area }} / {{ $role->rol }}</td>
                                <td class="px-3 py-2">{{ $cargoOptions[$role->cargo_id] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $schedules[$role->assit_schedule_id] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $role->finicial?->format('d-m-Y') }} al {{ $role->ffinal?->format('d-m-Y') }}</td>
                                <td class="px-3 py-2">
                                    @if (in_array($role->user_id, $professorIds, true))
                                        <span class="text-amber-300">Solo lectura</span>
                                    @else
                                        <button wire:click="toggleRoleSchedule({{ $role->id }})" class="{{ $role->status_schedule ? 'text-emerald-300' : 'text-gray-500' }}">
                                            {{ $role->status_schedule ? 'Hábil' : 'No hábil' }}
                                        </button>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if (! in_array($role->user_id, $professorIds, true))
                                        <button wire:click="editRole({{ $role->id }})" class="text-emerald-300 hover:text-emerald-200">Editar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-4 text-center text-gray-500">Sin resultados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <x-pagination-wrapper :paginator="$roles" />
            </div>

            <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-white">{{ $roleId ? 'Editar rol' : 'Nuevo rol' }}</h2>
                    <button wire:click="newRole" class="text-xs text-emerald-300 hover:text-emerald-200">Nuevo</button>
                </div>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Trabajador</label>
                        <select wire:model="roleUserId" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            <option value="">Seleccione</option>
                            @foreach ($workers as $worker) @if (! in_array($worker->id, $professorIds, true)) <option value="{{ $worker->id }}">{{ $worker->username }}</option> @endif @endforeach
                        </select>
                        @error('roleUserId') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Área</label>
                            <select wire:model="roleArea" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                                @foreach ($areas as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Rol</label>
                            <select wire:model="roleName" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                                @foreach ($roleNames as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Cargo</label>
                            <select wire:model="roleCargoId" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                                <option value="">Sin cargo</option>
                                @foreach ($cargoOptions as $id => $name) <option value="{{ $id }}">{{ $name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Horario</label>
                            <select wire:model="roleScheduleId" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                                <option value="">Sin horario</option>
                                @foreach ($schedules as $id => $name) <option value="{{ $id }}">{{ $name }}</option> @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Desde</label>
                            <input type="date" wire:model="roleFinicial" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('roleFinicial') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Hasta</label>
                            <input type="date" wire:model="roleFfinal" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            @error('roleFfinal') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    @if ($roleReadOnly)
                        <div class="rounded-lg border border-amber-500/20 bg-amber-500/5 px-3 py-2 text-xs text-amber-300">
                            El rol de este docente es de solo lectura en el módulo de asistencia.
                        </div>
                    @endif
                    <label class="flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" wire:model="roleStatusSchedule" class="rounded bg-gray-700 border-gray-600 text-emerald-500">
                        Aplica para asistencia
                    </label>
                    <button wire:click="saveRole" @if ($roleReadOnly) disabled @endif class="w-full rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25 disabled:opacity-40">
                        Guardar rol
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Cargos ── --}}
    @if ($tab === 'cargos')
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 overflow-x-auto rounded-xl border border-white/5 bg-gray-900/60">
                <table class="min-w-full text-left text-xs text-gray-300">
                    <thead class="bg-white/5 text-gray-400">
                        <tr>
                            <th class="px-3 py-2">N</th>
                            <th class="px-3 py-2">Cargo</th>
                            <th class="px-3 py-2">Descripción</th>
                            <th class="px-3 py-2">Estado</th>
                            <th class="px-3 py-2">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cargos as $cargo)
                            <tr class="border-t border-white/5 {{ $cargoId === $cargo->id ? 'bg-emerald-500/10' : '' }}">
                                <td class="px-3 py-2">{{ $cargos->firstItem() + $loop->index }}</td>
                                <td class="px-3 py-2">{{ $cargo->name }}</td>
                                <td class="px-3 py-2">{{ $cargo->descripcion ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    <button wire:click="toggleCargoStatus({{ $cargo->id }})" class="{{ $cargo->status === 'true' ? 'text-emerald-300' : 'text-gray-500' }}">
                                        {{ $cargo->status === 'true' ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </td>
                                <td class="px-3 py-2"><button wire:click="editCargo({{ $cargo->id }})" class="text-emerald-300 hover:text-emerald-200">Editar</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Sin cargos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <x-pagination-wrapper :paginator="$cargos" />
            </div>

            <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-white">{{ $cargoId ? 'Editar cargo' : 'Nuevo cargo' }}</h2>
                    <button wire:click="newCargo" class="text-xs text-emerald-300 hover:text-emerald-200">Nuevo</button>
                </div>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Nombre</label>
                        <input type="text" wire:model="cargoName" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        @error('cargoName') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Descripción</label>
                        <input type="text" wire:model="cargoDescripcion" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Observación</label>
                        <input type="text" wire:model="cargoObservation" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Estado</label>
                        <select wire:model="cargoStatus" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                            <option value="true">Activo</option>
                            <option value="false">Inactivo</option>
                        </select>
                    </div>
                    <button wire:click="saveCargo" class="w-full rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25">
                        Guardar cargo
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
