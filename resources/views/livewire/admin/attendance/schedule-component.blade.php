<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Asistencia</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Horarios de trabajo</h1>
            <p class="mt-2 text-sm text-gray-400">Estructura horario → semana → día → turno → hora, asignada a roles laborales vigentes.</p>
        </div>
        <a href="{{ route('admon.attendance.index') }}" class="text-sm text-gray-400 hover:text-white">Volver</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-white">Horarios</h2>
                <button wire:click="newSchedule" class="text-xs text-emerald-300 hover:text-emerald-200">Nuevo</button>
            </div>
            <div class="mt-3 space-y-1">
                @foreach ($schedules as $schedule)
                    <div class="flex items-center justify-between rounded-lg px-3 py-2 {{ $selectedScheduleId === $schedule['id'] ? 'bg-emerald-500/10' : 'bg-white/5' }}">
                        <button wire:click="selectSchedule({{ $schedule['id'] }})" class="text-left text-sm text-gray-200 hover:text-white">
                            {{ $schedule['name'] }}
                        </button>
                        <button wire:click="toggleStatus({{ $schedule['id'] }})" class="text-xs {{ $schedule['status'] === 'true' ? 'text-emerald-400' : 'text-gray-500' }}">
                            {{ $schedule['status'] === 'true' ? 'Activo' : 'Inactivo' }}
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 space-y-3 border-t border-white/5 pt-4">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Nombre</label>
                    <input type="text" wire:model="name" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                    @error('name') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Turnos</label>
                    <select wire:model="number_turn" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        @foreach (range(1, 4) as $n) <option value="{{ $n }}">{{ $n }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Descripción</label>
                    <textarea wire:model="description" rows="2" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white"></textarea>
                    @error('description') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Frecuencia</label>
                    <select wire:model="frecuency" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        <option value="SEMANAL">SEMANAL</option>
                        <option value="QUINCENAL">QUINCENAL</option>
                        <option value="MENSUAL">MENSUAL</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Estado</label>
                    <select wire:model="status" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                        <option value="true">Activo</option>
                        <option value="false">Inactivo</option>
                    </select>
                </div>
                <button wire:click="saveSchedule" class="w-full rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25">Guardar horario</button>
            </div>
        </div>

        <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5 lg:col-span-2">
            @if ($tree)
                <h2 class="text-sm font-semibold text-white">Estructura del horario</h2>
                <div class="mt-3 space-y-4">
                    @forelse ($tree['weeks'] ?? [] as $week)
                        <div class="rounded-lg border border-white/5 p-3">
                            <p class="text-sm font-medium text-white">Semana: {{ $week['name'] }} <span class="text-gray-500">#{{ $week['number_week'] }}</span></p>
                            <div class="mt-2 space-y-2 pl-3">
                                @forelse ($week['days'] ?? [] as $day)
                                    <div class="border-l border-white/10 pl-3">
                                        <p class="text-sm text-gray-300">Día: {{ $day['name'] }} <span class="text-gray-500">#{{ $day['number_day'] }}</span></p>
                                        @foreach ($day['turns'] ?? [] as $turn)
                                            <div class="mt-1 pl-3 text-xs text-gray-400">
                                                Turno: {{ $turn['name'] }}
                                                @foreach ($turn['hours'] ?? [] as $hour)
                                                    <span class="ml-2 rounded bg-white/5 px-2 py-1 text-gray-300">{{ sprintf('%02d:%02d', $hour['h'], $hour['m']) }} {{ $hour['type'] ? 'Ent.' : 'Sal.' }}</span>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-500">Sin días registrados.</p>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Sin semanas registradas.</p>
                    @endforelse
                </div>
            @else
                <p class="text-sm text-gray-500">Seleccione o cree un horario.</p>
            @endif

            @if ($selectedScheduleId)
                <div class="mt-5 grid gap-3 border-t border-white/5 pt-4 sm:grid-cols-2">
                    <div class="rounded-lg bg-white/5 p-3">
                        <p class="text-xs font-semibold text-gray-300">Agregar semana</p>
                        <input type="text" wire:model="weekName" placeholder="Nombre" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                        <select wire:model="weekNumber" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            @foreach (range(1, 5) as $n) <option value="{{ $n }}">Semana {{ $n }}</option> @endforeach
                        </select>
                        <button wire:click="addWeek" class="mt-2 text-xs text-emerald-300 hover:text-emerald-200">Guardar semana</button>
                        @error('weekName') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <p class="text-xs font-semibold text-gray-300">Agregar día</p>
                        <select wire:model="selectedWeekId" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            @foreach ($tree['weeks'] ?? [] as $week) <option value="{{ $week['id'] }}">{{ $week['name'] }}</option> @endforeach
                        </select>
                        <input type="text" wire:model="dayName" placeholder="Nombre del día" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                        <select wire:model="dayNumber" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            @foreach (range(1, 7) as $n) <option value="{{ $n }}">Día {{ $n }}</option> @endforeach
                        </select>
                        <button wire:click="addDay" class="mt-2 text-xs text-emerald-300 hover:text-emerald-200">Guardar día</button>
                        @error('dayName') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <p class="text-xs font-semibold text-gray-300">Agregar turno</p>
                        <select wire:model="selectedDayId" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            @foreach ($tree['weeks'] ?? [] as $week) @foreach ($week['days'] ?? [] as $day) <option value="{{ $day['id'] }}">{{ $day['name'] }}</option> @endforeach @endforeach
                        </select>
                        <input type="text" wire:model="turnName" placeholder="Nombre del turno" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                        <button wire:click="addTurn" class="mt-2 text-xs text-emerald-300 hover:text-emerald-200">Guardar turno</button>
                        @error('turnName') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <p class="text-xs font-semibold text-gray-300">Agregar hora</p>
                        <select wire:model="selectedTurnId" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            @foreach ($tree['weeks'] ?? [] as $week) @foreach ($week['days'] ?? [] as $day) @foreach ($day['turns'] ?? [] as $turn) <option value="{{ $turn['id'] }}">{{ $turn['name'] }}</option> @endforeach @endforeach @endforeach
                        </select>
                        <div class="mt-2 flex gap-2">
                            <input type="number" wire:model="hourH" min="0" max="23" class="w-1/2 rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            <input type="number" wire:model="hourM" min="0" max="59" class="w-1/2 rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                        </div>
                        <select wire:model="hourType" class="mt-2 w-full rounded bg-gray-800/50 border border-white/10 px-2 py-1.5 text-sm text-white">
                            <option value="1">Entrada</option>
                            <option value="0">Salida</option>
                        </select>
                        <button wire:click="addHour" class="mt-2 text-xs text-emerald-300 hover:text-emerald-200">Guardar hora</button>
                        @error('hourH') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-white/5 bg-gray-900/60 p-5">
        <h2 class="text-sm font-semibold text-white">Asignar horario al personal</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <select wire:model="workerRolId" class="rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                <option value="">Seleccione rol vigente</option>
                @foreach ($workers as $worker)
                    <option value="{{ $worker['rol_id'] }}">{{ $worker['username'] }} ({{ $worker['work_id'] }})</option>
                @endforeach
            </select>
            <select wire:model="workerScheduleId" class="rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                <option value="">Seleccione horario</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule['id'] }}">{{ $schedule['name'] }}</option>
                @endforeach
            </select>
            <button wire:click="assignWorker" class="rounded-lg bg-sky-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-sky-300 border border-sky-500/20 hover:bg-sky-500/25">Asignar</button>
        </div>
        @error('workerRolId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        @error('workerScheduleId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
    </div>
</div>
