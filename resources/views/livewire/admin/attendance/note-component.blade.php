<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Asistencia</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Permisos y observaciones</h1>
            <p class="mt-2 text-sm text-gray-400">Registros informativos por trabajador y fecha. No modifican marcaciones ni generan ausencias.</p>
        </div>
        <a href="{{ route('admon.attendance.index') }}" class="text-sm text-gray-400 hover:text-white">Volver</a>
    </div>

    <div class="rounded-xl border border-white/5 bg-gray-900/60 p-5">
        <h2 class="text-sm font-semibold text-white">Nuevo registro</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs text-gray-400 mb-1.5">Trabajador</label>
                <select wire:model="user_id" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                    <option value="">Seleccione</option>
                    @foreach ($workers as $id => $username)
                        <option value="{{ $id }}">{{ $username }}</option>
                    @endforeach
                </select>
                @error('user_id') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1.5">Fecha</label>
                <input type="date" wire:model="date" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                @error('date') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1.5">Tipo</label>
                <select wire:model="type" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                    <option value="PERMISO">Permiso</option>
                    <option value="OBSERVACION">Observación</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1.5">Desde (opcional)</label>
                <input type="time" wire:model="time_start" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                @error('time_start') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1.5">Hasta (opcional)</label>
                <input type="time" wire:model="time_end" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white">
                @error('time_end') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs text-gray-400 mb-1.5">Descripción</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-lg bg-gray-800/50 border border-white/10 px-3 py-2 text-sm text-white"></textarea>
                @error('description') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>
        <button wire:click="create" class="mt-4 rounded-lg bg-emerald-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25">Guardar registro</button>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-white/5 bg-gray-900/60">
        <table class="min-w-full text-left text-xs text-gray-300">
            <thead class="bg-white/5 text-gray-400">
                <tr>
                    <th class="px-3 py-2">Fecha</th>
                    <th class="px-3 py-2">Trabajador</th>
                    <th class="px-3 py-2">Tipo</th>
                    <th class="px-3 py-2">Rango</th>
                    <th class="px-3 py-2">Descripción</th>
                    <th class="px-3 py-2">Registrado por</th>
                    <th class="px-3 py-2">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notes as $note)
                    <tr class="border-t border-white/5">
                        <td class="px-3 py-2">{{ $note['date'] }}</td>
                        <td class="px-3 py-2">{{ $note['worker'] ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $note['type'] }}</td>
                        <td class="px-3 py-2">{{ $note['range'] }}</td>
                        <td class="px-3 py-2">{{ $note['description'] }}</td>
                        <td class="px-3 py-2">{{ $note['author'] ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <button wire:click="annul({{ $note['id'] }})" class="text-red-300 hover:text-red-200">Anular</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Sin registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
