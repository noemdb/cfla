<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Asistencia</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Formato de Asistencia - BIO</h1>
            <p class="mt-2 text-sm text-gray-400">Consultas por fecha, trabajador, cargo y horario laboral.</p>
        </div>
        <a href="{{ route('admon.attendance.index') }}" class="text-sm text-gray-400 hover:text-white">Volver</a>
    </div>

    <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Fecha Inicial</label>
                <input type="date" wire:model="finicial" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                @error('finicial') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Fecha Final</label>
                <input type="date" wire:model="ffinal" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                @error('ffinal') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Horarios</label>
                <select wire:model="assit_schedule_id" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                    <option value="">Seleccione</option>
                    @foreach ($schedules as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Cargo</label>
                <select wire:model="cargo_id" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                    <option value="">Seleccione</option>
                    @foreach ($cargos as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Formato</label>
                <select wire:model="mode" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                    <option value="group">Grupal</option>
                    <option value="personal">Personal</option>
                </select>
            </div>
            @if ($mode === 'personal')
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Personal</label>
                    <select wire:model="user_id" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                        <option value="">Seleccione</option>
                        @foreach ($workers as $id => $username)
                            <option value="{{ $id }}">{{ $username }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap gap-3">
            <button wire:click="search" wire:loading.attr="disabled"
                    class="rounded-lg bg-emerald-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25 disabled:opacity-50">
                Buscar
            </button>
            @if ($searched)
                <button wire:click="exportCsv"
                        class="rounded-lg bg-white/5 px-4 py-2 text-xs font-bold uppercase tracking-widest text-gray-300 border border-white/10 hover:text-white">
                    Excel / CSV
                </button>
                <a href="{{ $printUrl }}" target="_blank"
                   class="rounded-lg bg-sky-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-sky-300 border border-sky-500/20 hover:bg-sky-500/25">
                    Imprimir / PDF
                </a>
            @endif
        </div>
    </div>

    @if ($searched && $mode === 'group')
        @forelse ($rows as $card)
            <div class="card mt-5 rounded-lg border border-white/5 bg-gray-900/60 pb-2">
                <div class="rounded-t-lg bg-blue-500/10 px-3 py-2">
                    <span class="font-bold text-white">{{ $card['date']->format('d-m-Y') }}</span>
                </div>
                <div class="p-3">
                    <table class="w-full table-sm table-striped table-hover text-xs text-gray-300">
                        <thead class="bg-white/5 text-gray-400">
                            <tr>
                                <th class="px-2 py-1">N</th>
                                <th class="px-2 py-1">UNIDAD OPERATIVA</th>
                                <th class="px-2 py-1">NOMBRE</th>
                                <th class="px-2 py-1">CEDULA</th>
                                <th class="px-2 py-1">CARGO</th>
                                <th class="px-2 py-1 text-center">ENTRADA / SALIDA (Turnos)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($card['workers'] as $row)
                                <tr class="border-t border-white/5">
                                    <td class="px-2 py-1">{{ $loop->iteration }}</td>
                                    <td class="px-2 py-1">{{ $row['worker']->area ?? 'N/A' }}</td>
                                    <td class="px-2 py-1">{{ $row['worker']->fullname }}</td>
                                    <td class="px-2 py-1">{{ $row['worker']->number_id }}</td>
                                    <td class="px-2 py-1">{{ $row['worker']->cargo_name }}</td>
                                    <td class="px-2 py-1 text-center">
                                        @forelse ($row['pairs'] as $pair)
                                            <span class="mr-1 inline-block rounded border border-white/10 bg-white/5 px-2 py-1">
                                                <span class="text-emerald-300">{{ $pair['in']->time ?? '--:--' }}</span>
                                                -
                                                <span class="text-red-300">{{ $pair['out']->time ?? '--:--' }}</span>
                                            </span>
                                        @empty
                                            <span class="text-gray-500">--:--</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-3 text-center text-gray-500">No se encontraron datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="mt-5 rounded-lg border border-white/5 bg-gray-900/60 p-6 text-center text-sm text-gray-500">
                No se encontraron datos.
            </div>
        @endforelse
    @endif

    @if ($searched && $mode === 'personal')
        <div class="mt-5 rounded-lg border border-white/5 bg-gray-900/60 p-3">
            <table class="w-full table-sm table-striped table-hover text-xs text-gray-300">
                <thead class="bg-white/5 text-gray-400">
                    <tr>
                        <th class="px-2 py-1">N</th>
                        <th class="px-2 py-1">NOMBRE</th>
                        <th class="px-2 py-1">CEDULA</th>
                        <th class="px-2 py-1">CARGO</th>
                        <th class="px-2 py-1">FECHA</th>
                        <th class="px-2 py-1 text-center">ENTRADA / SALIDA (Turnos)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($personalRows as $row)
                        <tr class="border-t border-white/5">
                            <td class="px-2 py-1">{{ $loop->iteration }}</td>
                            <td class="px-2 py-1">{{ $row['worker']->fullname }}</td>
                            <td class="px-2 py-1">{{ $row['worker']->number_id }}</td>
                            <td class="px-2 py-1">{{ $row['worker']->cargo_name }}</td>
                            <td class="px-2 py-1">{{ \Carbon\Carbon::parse($row['date'])->format('d-m-Y') }} <span class="capitalize text-gray-500">{{ $row['day'] }}</span></td>
                            <td class="px-2 py-1 text-center">
                                @forelse ($row['pairs'] as $pair)
                                    <span class="mr-1 inline-block rounded border border-white/10 bg-white/5 px-2 py-1">
                                        <span class="text-emerald-300">{{ $pair['in']->time ?? '--:--' }}</span>
                                        -
                                        <span class="text-red-300">{{ $pair['out']->time ?? '--:--' }}</span>
                                    </span>
                                @empty
                                    <span class="text-gray-500">--:--</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-3 text-center text-gray-500">No se encontraron datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($searched && $absent)
        <div class="mt-5 rounded-lg border border-amber-500/20 bg-amber-500/5 p-4">
            <h2 class="text-sm font-semibold text-amber-300">Ausentes</h2>
            <p class="mt-1 text-xs text-gray-400">Sin marcaciones en el rango. No se declara ausencia automáticamente.</p>
            <ul class="mt-2 space-y-1 text-sm text-gray-300">
                @foreach ($absent as $worker)
                    <li>{{ $worker['name'] }} <span class="text-gray-500">({{ $worker['work_id'] }})</span></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($searched && $notes)
        <div class="mt-5 rounded-lg border border-white/5 bg-gray-900/60 p-4">
            <h2 class="text-sm font-semibold text-white">Permisos y observaciones (informativo)</h2>
            <ul class="mt-2 space-y-1 text-sm text-gray-300">
                @foreach ($notes as $note)
                    <li><span class="text-amber-300">{{ $note->type }}</span> · {{ $note->date->format('d-m-Y') }} · {{ $note->description }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
