<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Asistencia</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Carga de marcajes</h1>
            <p class="mt-2 text-sm text-gray-400">Revisa el archivo antes de registrarlo. La vista previa no escribe en la base de datos.</p>
        </div>
        <a href="{{ route('admon.attendance.index') }}" class="text-sm text-gray-400 hover:text-white">Volver</a>
    </div>

    @if ($message)
        <div class="mb-5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ $message }}</div>
    @endif

    <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Archivo CSV</label>
                <input type="file" wire:model="file" accept=".csv,.txt"
                    class="w-full text-sm text-gray-300 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-500/15 file:px-3 file:py-2 file:text-xs file:text-emerald-300 hover:file:bg-emerald-500/25">
                @error('file') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Delimitador</label>
                <select wire:model="delimiter" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                    <option value=",">Coma (,)</option>
                    <option value=";">Punto y coma (;)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Codificación</label>
                <select wire:model="encoding" class="w-full bg-gray-800/50 border border-white/10 rounded-lg px-3 py-2 text-sm text-white">
                    <option value="UTF-8">UTF-8</option>
                    <option value="ISO-8859-1">ISO-8859-1</option>
                    <option value="Windows-1252">Windows-1252</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex gap-3">
            <button wire:click="generatePreview" wire:loading.attr="disabled"
                class="rounded-lg bg-emerald-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25 disabled:opacity-50">
                Previsualizar
            </button>
            @if ($batchId)
                <button wire:click="confirm" wire:loading.attr="disabled"
                    class="rounded-lg bg-sky-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-sky-300 border border-sky-500/20 hover:bg-sky-500/25 disabled:opacity-50">
                    Confirmar carga
                </button>
                <button wire:click="cancel" class="rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-widest text-gray-400 border border-white/10 hover:text-white">
                    Descartar
                </button>
            @endif
        </div>
    </div>

    @if ($counts)
        <div class="mt-6 grid gap-3 sm:grid-cols-4">
            <div class="rounded-lg border border-white/5 bg-gray-900/60 p-4">
                <p class="text-xs text-gray-400">Total de filas</p>
                <p class="mt-1 text-2xl font-semibold text-white">{{ $counts['total'] }}</p>
            </div>
            <div class="rounded-lg border border-emerald-500/20 bg-emerald-500/5 p-4">
                <p class="text-xs text-emerald-300/70">A registrar</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-300">{{ $counts['accepted'] }}</p>
            </div>
            <div class="rounded-lg border border-amber-500/20 bg-amber-500/5 p-4">
                <p class="text-xs text-amber-300/70">Duplicadas</p>
                <p class="mt-1 text-2xl font-semibold text-amber-300">{{ $counts['duplicates'] }}</p>
            </div>
            <div class="rounded-lg border border-red-500/20 bg-red-500/5 p-4">
                <p class="text-xs text-red-300/70">Rechazadas</p>
                <p class="mt-1 text-2xl font-semibold text-red-300">{{ $counts['rejected'] }}</p>
            </div>
        </div>

        <div class="mt-6 overflow-x-auto rounded-xl border border-white/5 bg-gray-900/60">
            <table class="min-w-full text-left text-xs text-gray-300">
                <thead class="bg-white/5 text-gray-400">
                    <tr>
                        <th class="px-3 py-2">Trabajador</th>
                        <th class="px-3 py-2">Tarjeta</th>
                        <th class="px-3 py-2">Fecha / hora</th>
                        <th class="px-3 py-2">Evento</th>
                        <th class="px-3 py-2">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_merge($acceptedRows, $duplicateRows, $rejectedRows) as $row)
                        <tr class="border-t border-white/5">
                            <td class="px-3 py-2">{{ $row['device_user'] }} <span class="text-gray-500">({{ $row['work_id'] }})</span></td>
                            <td class="px-3 py-2">{{ $row['card_id'] ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $row['event_at'] ?? trim($row['date'].' '.$row['time']) }}</td>
                            <td class="px-3 py-2">{{ $row['event_label'] }} <span class="text-gray-500">{{ $row['event_code'] }}</span></td>
                            <td class="px-3 py-2">
                                @if ($row['duplicate'])
                                    <span class="text-amber-300">Duplicada</span>
                                @elseif ($row['error'])
                                    <span class="text-red-300">{{ $row['error'] }}</span>
                                @else
                                    <span class="text-emerald-300">A registrar</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
