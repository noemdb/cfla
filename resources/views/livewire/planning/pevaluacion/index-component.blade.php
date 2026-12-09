<div class="fade-in"
     x-data="{
        restored: false,
        init() {
          if (this.restored) return;
          this.restored = true;
          const saved = localStorage.getItem('pevaluacion_filters');
          if (saved) {
            try {
              const parsed = JSON.parse(saved);
              if ($wire && parsed && typeof parsed === 'object') {
                $wire.restoreFilters(parsed);
              }
            } catch (e) {
              console.error('Failed to parse filters from localStorage', e);
            }
          }
        },
        saveFilters() {
          if (!$wire) return;
          const data = {
            search: $wire.search,
            filter_pestudio: $wire.filter_pestudio,
            filter_profesor: $wire.filter_profesor,
            filter_grado: $wire.filter_grado,
            filter_seccion: $wire.filter_seccion,
            filter_asignatura: $wire.filter_asignatura,
            filter_lapso: $wire.filter_lapso,
            filter_pensum_status: $wire.filter_pensum_status
          };
          localStorage.setItem('pevaluacion_filters', JSON.stringify(data));
        }
      }"
     x-init="init()">
    @php
        // Fallback defensivo: evita un 500 si el componente desplegado todavía
        // no expone las propiedades nuevas (deploy parcial / caché obsoleta).
        $filter_grados = $filter_grados ?? [];
        $filter_secciones = $filter_secciones ?? [];
        $filter_asignaturas = $filter_asignaturas ?? [];
        $filter_asignatura = $filter_asignatura ?? '';
    @endphp
    <!-- Header -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-white mb-2">Carga Académica</h1>
            <p class="text-emerald-400 font-medium">Asignación de profesores a áreas de formación, secciones y lapsos.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 rounded-lg border border-emerald-500/20 transition-all duration-300 text-sm font-bold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Nueva Asignación
            </button>
            <button wire:click="$refresh"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-white/5 hover:bg-white/10 text-gray-300 rounded-lg border border-white/5 transition-all duration-300 text-sm font-bold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Refrescar
            </button>
            <button type="button" wire:click="openReplicateWizard"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 rounded-lg border border-cyan-500/20 transition-all duration-300 text-sm font-bold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>
                </svg>
                Replicar Carga
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 p-5 rounded-lg mb-8"
         @change="saveFilters()">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Plan de Estudio</label>
                <select wire:model.live="filter_pestudio"
                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                    <option value="">Todos</option>
                    @foreach($pestudios as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-widest mb-1.5 transition-colors {{ (!$filter_pestudio || !$filter_grado) ? 'text-gray-600' : 'text-gray-500' }}">
                    Grado / Sección
                    @if(!$filter_pestudio)
                        <span class="normal-case font-normal text-[9px] tracking-normal">— seleccione Plan</span>
                    @elseif(!$filter_grado)
                        <span class="normal-case font-normal text-[9px] tracking-normal">— seleccione Grado</span>
                    @endif
                </label>
                <div class="flex w-full rounded-lg" role="group">
                    <select wire:model.live="filter_grado" @disabled(!$filter_pestudio)
                        class="w-1/2 bg-white/5 border border-white/10 text-gray-300 rounded-l-lg rounded-r-none px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed {{ !$filter_pestudio ? 'opacity-60' : '' }}">
                        <option value="">{{ $filter_pestudio ? 'Todos' : 'Seleccione Plan primero' }}</option>
                        @foreach($filter_grados as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filter_seccion" @disabled(!$filter_pestudio || !$filter_grado)
                        class="w-1/2 -ml-px bg-white/5 border border-white/10 text-gray-300 rounded-r-lg rounded-l-none px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed {{ (!$filter_pestudio || !$filter_grado) ? 'opacity-60' : '' }}">
                        <option value="">{{ !$filter_pestudio ? 'Elija un plan' : ($filter_grado ? 'Todos' : 'Elija un grado') }}</option>
                        @foreach($filter_secciones as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest mb-1.5 transition-colors {{ !$filter_pestudio ? 'text-gray-600' : 'text-gray-500' }}">
                    Asignatura
                    @if(!$filter_pestudio)
                        <span class="normal-case font-normal text-[9px] tracking-normal">— seleccione Plan</span>
                    @endif
                </label>
                <select wire:model.live="filter_asignatura" @disabled(!$filter_pestudio)
                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed {{ !$filter_pestudio ? 'opacity-60' : '' }}">
                    <option value="">{{ $filter_pestudio ? 'Todas' : 'Seleccione Plan primero' }}</option>
                    @foreach($filter_asignaturas as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Buscar</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Profesor, asignatura, sección..."
                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Profesor</label>
                <select wire:model.live="filter_profesor"
                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                    <option value="">Todos</option>
                    @foreach($profesors as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Momento</label>
                <select wire:model.live="filter_lapso"
                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                    <option value="">Todos</option>
                    @foreach($lapsos as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1.5">Pensum</label>
                <div class="flex w-full rounded-lg" role="group">
                    <select wire:model.live="filter_pensum_status"
                        class="flex-1 min-w-0 bg-white/5 border border-white/10 text-gray-300 rounded-l-lg rounded-r-none px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                        <option value="">Todos</option>
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                    </select>
                    <button wire:click="resetFilters"
                        @click="localStorage.removeItem('pevaluacion_filters')"
                        title="Limpiar filtros"
                        aria-label="Limpiar filtros"
                        class="shrink-0 -ml-px inline-flex items-center justify-center px-3 py-2 bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 rounded-r-lg rounded-l-none border border-amber-500/20 transition-all duration-300 text-sm font-bold whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>
    {{-- ===== View Container (Grid/Table toggle) ===== --}}
    <div x-cloak
         x-data="{ mode: localStorage.getItem('pevaluacions-view-mode') || 'table' }"
         x-init="if (!localStorage.getItem('pevaluacions-view-mode')) localStorage.setItem('pevaluacions-view-mode', 'table')">

        {{-- View mode toggle: Grid/Table --}}
        <div wire:ignore.self class="mb-4 flex items-center justify-end gap-2">
            <button @click="mode = 'grid'; localStorage.setItem('pevaluacions-view-mode', 'grid')"
                :class="mode === 'grid' ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-gray-800/50 text-gray-500 border-white/5 hover:text-gray-300'"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border transition-all duration-200 text-[10px] font-bold">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
                <span class="hidden sm:inline">Grid</span>
            </button>
            <button @click="mode = 'table'; localStorage.setItem('pevaluacions-view-mode', 'table')"
                :class="mode === 'table' ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-gray-800/50 text-gray-500 border-white/5 hover:text-gray-300'"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border transition-all duration-200 text-[10px] font-bold">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span class="hidden sm:inline">Tabla</span>
            </button>
        </div>

        {{-- ── Table Mode ── --}}
        <div x-show="mode === 'table'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">

            <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <div wire:loading wire:target="sortBy,search,filter_pestudio,filter_grado,filter_seccion,filter_profesor,filter_lapso,resetFilters,paginate" class="animate-pulse space-y-4 p-5">
                <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                <div class="h-4 bg-gray-200 rounded w-full"></div>
            </div>

            <table wire:loading.remove wire:target="sortBy,search,filter_pestudio,filter_grado,filter_seccion,filter_profesor,filter_lapso,resetFilters,paginate" class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/5">
                        <th class="text-left px-5 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500">
                            <button wire:click="sortBy('pevaluacions.id')" class="flex items-center gap-1 hover:text-white transition-colors">
                                #
                                @if($sortField === 'pevaluacions.id')
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $sortDirection === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7' }}"></path>
                                    </svg>
                                @endif
                            </button>
                        </th>
                        <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500">
                            <button wire:click="sortBy('profesor_id')" class="flex items-center gap-1 hover:text-white transition-colors">
                                Profesor
                                @if($sortField === 'profesor_id')
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $sortDirection === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7' }}"></path>
                                    </svg>
                                @endif
                            </button>
                        </th>
                        <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500 hidden md:table-cell">Plan Est.</th>
                        <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500">Área / Grado / Sección</th>
                        <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500 hidden lg:table-cell">Momento</th>
                        <th class="text-center px-4 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500">Act.</th>
                        <th class="text-right px-5 py-2.5 text-[10px] font-bold uppercase tracking-widest text-gray-500">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($pevaluacions as $pevaluacion)
                        @php $lapsoClosed = $pevaluacion->is_lapso_closed; @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors {{ $lapsoClosed ? 'border-l-4 border-red-500 bg-red-50' : '' }}">
                            <td class="px-5 py-2 text-sm text-gray-400 font-mono">{{ $pevaluacion->id }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs font-bold shrink-0">
                                        {{ strtoupper(substr($pevaluacion->profesor?->name ?? '?', 0, 1)) }}{{ strtoupper(substr($pevaluacion->profesor?->lastname ?? '', 0, 1)) }}
                                    </div>
                                    <span class="text-sm text-white font-medium">{{ $pevaluacion->profesor?->full_name ?? '—' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-2 hidden md:table-cell">
                                <span class="inline-flex items-center px-2 py-0.5 bg-cyan-500/10 text-cyan-400 text-[10px] font-bold rounded-md border border-cyan-500/20">
                                    {{ $pevaluacion->pensum?->pestudio?->code ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <span class="text-sm text-gray-200">{{ $pevaluacion->pensum?->asignatura?->name ?? '—' }}</span>
                                <span class="block text-[10px] text-cyan-400/80 mt-0.5" title="Plan de Estudio">
                                    {{ $pevaluacion->pensum?->pestudio?->name ?? '—' }}
                                </span>
                                <span class="block text-[10px] text-gray-500 mt-0.5">
                                    {{ $pevaluacion->seccion?->grado?->name ?? '?' }} - Secc. {{ $pevaluacion->seccion?->name ?? '?' }}
                                </span>
                                @if($pevaluacion->grupo_estable_id)
                                    <span class="block text-[10px] text-amber-400/90 mt-0.5">
                                        Grupo: {{ $pevaluacion->grupoEstable?->name ?? '—' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2 hidden lg:table-cell">
                                <span class="text-sm text-gray-300">{{ $pevaluacion->lapso?->name ?? '—' }}</span>
                                @if($lapsoClosed)
                                    <br><span class="text-[10px] text-red-400 font-medium">Cerrado</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] h-7 rounded-lg bg-white/5 text-gray-300 text-sm font-bold px-2">
                                    {{ $pevaluacion->activities_count }}
                                </span>
                            </td>
                            <td class="px-5 py-2 text-right">
                                {{-- btnGroup: Action buttons with mobile dropdown --}}
                                <div class="flex items-center justify-end gap-1.5 shrink-0"
                                     x-data="{ actionsOpen: false }"
                                     @click.away="actionsOpen = false">

                                    {{-- Desktop group: all 3 buttons inline on sm+ --}}
                                    <div class="hidden sm:flex items-center gap-1.5">
                                        <button type="button" wire:click="showPreview({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 bg-white/5 hover:bg-cyan-500/10 rounded-lg border border-white/5 hover:border-cyan-500/20 text-gray-400 hover:text-cyan-400 transition-all duration-200"
                                            title="Vista previa"
                                            aria-label="Vista previa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </button>
                                        <button type="button" wire:click="edit({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg border transition-all duration-200
                                                {{ $lapsoClosed
                                                    ? 'bg-gray-800/50 text-gray-600 cursor-not-allowed border-transparent'
                                                    : 'bg-white/5 hover:bg-emerald-500/10 border-white/5 hover:border-emerald-500/20 text-gray-400 hover:text-emerald-400' }}"
                                            title="{{ $lapsoClosed ? 'Lapso cerrado: no se puede editar' : 'Editar asignación' }}"
                                            aria-label="Editar asignación"
                                            @if($lapsoClosed) disabled @endif>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>
                                        @php $delDisabled = ($pevaluacion->activities_count > 0); @endphp
                                        <button type="button" wire:click="confirmDelete({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg border transition-all duration-200
                                                {{ $delDisabled
                                                    ? 'bg-gray-800/50 text-gray-600 cursor-not-allowed border-transparent'
                                                    : 'bg-white/5 hover:bg-red-500/10 border-white/5 hover:border-red-500/20 text-gray-400 hover:text-red-400' }}"
                                            title="Eliminar asignación"
                                            aria-label="Eliminar asignación"
                                            @if($delDisabled) disabled @endif>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </div>

                                    {{-- Mobile: "···" dropdown (solo visible en mobile) --}}
                                    <div class="relative sm:hidden">
                                        <button @click="actionsOpen = !actionsOpen"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white bg-gray-100 dark:bg-slate-700/30 hover:bg-gray-200 dark:hover:bg-slate-600/50 border border-gray-200 dark:border-slate-600/30 transition-all"
                                            title="Más acciones"
                                            aria-label="Más acciones">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4z"/>
                                                <path d="M10 12a2 2 0 110-4 2 2 0 010 4z"/>
                                                <path d="M10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                            </svg>
                                        </button>

                                        <div x-show="actionsOpen"
                                             x-transition:enter="transition ease-out duration-100"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-75"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="absolute right-0 z-50 mt-1 min-w-[200px] bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-lg shadow-xl py-1"
                                             @click="actionsOpen = false">

                                            {{-- Vista previa --}}
                                            <button type="button" wire:click="showPreview({{ $pevaluacion->id }})"
                                                class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                <svg class="w-4 h-4 shrink-0 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                Vista previa
                                            </button>

                                            {{-- Editar --}}
                                            @if(!$lapsoClosed)
                                                <button type="button" wire:click="edit({{ $pevaluacion->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                    <svg class="w-4 h-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Editar asignación
                                                </button>
                                            @else
                                                <span class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-500 cursor-not-allowed">
                                                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Editar asignación
                                                </span>
                                            @endif

                                            {{-- Eliminar --}}
                                            @php $delDisabled = ($pevaluacion->activities_count > 0); @endphp
                                            @if(!$delDisabled)
                                                <button type="button" wire:click="confirmDelete({{ $pevaluacion->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                    <svg class="w-4 h-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    Eliminar asignación
                                                </button>
                                            @else
                                                <span class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-500 cursor-not-allowed">
                                                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    Eliminar asignación
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div>
                                    <svg class="w-14 h-14 text-gray-700 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                                    </svg>
                                    <p class="text-gray-500 font-medium mb-1">No hay asignaciones registradas</p>
                                    <p class="text-gray-600 text-sm">Crea la primera asignación usando el botón "Nueva Asignación".</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pevaluacions->hasPages())
            <div class="px-5 py-2 border-t border-white/5">
                @include('components.pagination-wrapper', ['paginator' => $pevaluacions])
            </div>
        @endif
            </div>
        </div> {{-- end table mode --}}

        {{-- ── Grid Mode ── --}}
        <div x-show="mode === 'grid'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">

            <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 rounded-lg p-5">
                <div wire:loading wire:target="sortBy,search,filter_pestudio,filter_grado,filter_seccion,filter_profesor,filter_lapso,resetFilters,paginate" class="animate-pulse space-y-4">
                    <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                    <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                    <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                    <div class="h-4 bg-gray-200 rounded w-full mb-2"></div>
                    <div class="h-4 bg-gray-200 rounded w-full"></div>
                </div>
                <div wire:loading.remove wire:target="sortBy,search,filter_pestudio,filter_grado,filter_seccion,filter_profesor,filter_lapso,resetFilters,paginate" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2.5">
                    @forelse($pevaluacions as $pevaluacion)
                        @php $lapsoClosed = $pevaluacion->is_lapso_closed; @endphp
                        @php $delDisabled = ($pevaluacion->activities_count > 0); @endphp
                        <div class="bg-gray-900/60 backdrop-blur-md border border-white/5 rounded-lg p-4 space-y-3">
                            {{-- Header: avatar + nombre --}}
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs font-bold shrink-0">
                                        {{ strtoupper(substr($pevaluacion->profesor?->name ?? '?', 0, 1)) }}{{ strtoupper(substr($pevaluacion->profesor?->lastname ?? '', 0, 1)) }}
                                    </div>
                                    <span class="text-sm text-white font-medium truncate">{{ $pevaluacion->profesor?->full_name ?? '—' }}</span>
                                </div>
                                <span class="text-[10px] text-gray-500 font-mono shrink-0">#{{ $pevaluacion->id }}</span>
                            </div>

                            {{-- Asignatura + Grado/Sección --}}
                            <div class="min-w-0">
                                <span class="text-sm text-gray-200">{{ $pevaluacion->pensum?->asignatura?->name ?? '—' }}</span>
                                <span class="block text-[10px] text-cyan-400/80 mt-0.5" title="Plan de Estudio">
                                    {{ $pevaluacion->pensum?->pestudio?->name ?? '—' }}
                                </span>
                                <span class="block text-[10px] text-gray-500 mt-0.5">
                                    {{ $pevaluacion->seccion?->grado?->name ?? '?' }} - Secc. {{ $pevaluacion->seccion?->name ?? '?' }}
                                </span>
                            </div>

                            {{-- Badges: Plan Estudio + Momento --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 bg-cyan-500/10 text-cyan-400 text-[10px] font-bold rounded-md border border-cyan-500/20">
                                    {{ $pevaluacion->pensum?->pestudio?->code ?? '—' }}
                                </span>
                                <span class="text-[10px] text-gray-400">{{ $pevaluacion->lapso?->name ?? '—' }}</span>
                                @if($pevaluacion->grupo_estable_id)
                                    <span class="inline-flex items-center px-2 py-0.5 bg-amber-500/10 text-amber-400 text-[10px] font-bold rounded-md border border-amber-500/20">
                                        {{ $pevaluacion->grupoEstable?->name ?? 'Grupo' }}
                                    </span>
                                @endif
                                @if($lapsoClosed)
                                    <span class="text-[10px] text-red-400 font-medium">Cerrado</span>
                                @endif
                            </div>

                            {{-- Footer: activities + actions --}}
                            <div class="flex items-center justify-between pt-2 border-t border-white/5">
                                <span class="inline-flex items-center gap-1.5 text-[10px] text-gray-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                    </svg>
                                    {{ $pevaluacion->activities_count }} actividades
                                </span>

                                {{-- btnGroup: actions --}}
                                <div class="flex items-center gap-1.5 shrink-0"
                                     x-data="{ gActions: false }"
                                     @click.away="gActions = false">
                                    <div class="hidden sm:flex items-center gap-1.5">
                                        <button type="button" wire:click="showPreview({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 bg-white/5 hover:bg-cyan-500/10 rounded-lg border border-white/5 hover:border-cyan-500/20 text-gray-400 hover:text-cyan-400 transition-all duration-200"
                                            title="Vista previa" aria-label="Vista previa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                        <button type="button" wire:click="edit({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg border transition-all duration-200
                                                {{ $lapsoClosed
                                                    ? 'bg-gray-800/50 text-gray-600 cursor-not-allowed border-transparent'
                                                    : 'bg-white/5 hover:bg-emerald-500/10 border-white/5 hover:border-emerald-500/20 text-gray-400 hover:text-emerald-400' }}"
                                            title="{{ $lapsoClosed ? 'Lapso cerrado: no se puede editar' : 'Editar asignaci&oacute;n' }}"
                                            aria-label="Editar asignaci&oacute;n"
                                            @if($lapsoClosed) disabled @endif>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button type="button" wire:click="confirmDelete({{ $pevaluacion->id }})"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg border transition-all duration-200
                                                {{ $delDisabled
                                                    ? 'bg-gray-800/50 text-gray-600 cursor-not-allowed border-transparent'
                                                    : 'bg-white/5 hover:bg-red-500/10 border-white/5 hover:border-red-500/20 text-gray-400 hover:text-red-400' }}"
                                            title="Eliminar asignaci&oacute;n"
                                            aria-label="Eliminar asignaci&oacute;n"
                                            @if($delDisabled) disabled @endif>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="relative sm:hidden">
                                        <button @click="gActions = !gActions"
                                            class="min-w-[44px] min-h-[44px] p-1.5 rounded-lg text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white bg-gray-100 dark:bg-slate-700/30 hover:bg-gray-200 dark:hover:bg-slate-600/50 border border-gray-200 dark:border-slate-600/30 transition-all"
                                            title="M&aacute;s acciones" aria-label="M&aacute;s acciones">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4z"/>
                                                <path d="M10 12a2 2 0 110-4 2 2 0 010 4z"/>
                                                <path d="M10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                            </svg>
                                        </button>
                                        <div x-show="gActions"
                                             x-transition:enter="transition ease-out duration-100"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-75"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="absolute right-0 z-50 mt-1 min-w-[200px] bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-lg shadow-xl py-1"
                                             @click="gActions = false">
                                            <button type="button" wire:click="showPreview({{ $pevaluacion->id }})"
                                                class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                <svg class="w-4 h-4 shrink-0 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                Vista previa
                                            </button>
                                            @if(!$lapsoClosed)
                                                <button type="button" wire:click="edit({{ $pevaluacion->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                    <svg class="w-4 h-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Editar asignaci&oacute;n
                                                </button>
                                            @else
                                                <span class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-500 cursor-not-allowed">
                                                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Editar asignaci&oacute;n
                                                </span>
                                            @endif
                                            @if(!$delDisabled)
                                                <button type="button" wire:click="confirmDelete({{ $pevaluacion->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-700/50 transition-colors text-left">
                                                    <svg class="w-4 h-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    Eliminar asignaci&oacute;n
                                                </button>
                                            @else
                                                <span class="w-full flex items-center gap-2 px-3 py-2.5 text-xs text-gray-500 cursor-not-allowed">
                                                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    Eliminar asignaci&oacute;n
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-16">
                            <svg class="w-14 h-14 text-gray-700 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                            <p class="text-gray-500 font-medium mb-1">No hay asignaciones registradas</p>
                            <p class="text-gray-600 text-sm">Crea la primera asignaci&oacute;n usando el bot&oacute;n "Nueva Asignaci&oacute;n".</p>
                        </div>
                    @endforelse
                </div>

                @if($pevaluacions->hasPages())
                    <div class="mt-4 px-2 py-2 border-t border-white/5">
                        @include('components.pagination-wrapper', ['paginator' => $pevaluacions])
                    </div>
                @endif
            </div>
        </div> {{-- end grid mode --}}

    </div> {{-- end view container --}}

    <!-- ===== MODAL: Confirmar Eliminación ===== -->
    <x-modal title="Eliminar Carga Académica" blur="lg" wire:model="confirmDeleteId" max-width="md" persistent>
        <div class="p-6 text-center">
            <svg class="w-16 h-16 text-red-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L4.34 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
            </svg>
            <h3 class="text-lg font-bold text-white mb-2">¿Eliminar esta asignación?</h3>
            <p class="text-sm text-gray-400 mb-6">Esta acción eliminará la asignación de carga académica. Solo se puede eliminar si no tiene actividades registradas.</p>
            <div class="flex justify-center gap-3">
                <x-button flat label="Cancelar" x-on:click="confirmDeleteId = null" />
                <x-button negative label="Eliminar" wire:click="destroy" spinner="destroy" />
            </div>
        </div>
    </x-modal>

    <!-- ===== MODAL: Vista Previa ===== -->
    <x-modal blur="lg" wire:model="previewMode" max-width="2xl">
        @if($previewPevaluacion)
            @php $previewLapsoClosed = $previewPevaluacion->is_lapso_closed; @endphp
            <div class="w-full bg-gray-900 border border-white/10 rounded-2xl shadow-2xl shadow-black/70 overflow-hidden">
                {{-- Header sólido --}}
                <div class="flex items-start justify-between gap-4 px-6 py-5 bg-gray-950/70 border-b border-white/10">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-emerald-500/15 border border-emerald-500/25 flex items-center justify-center text-emerald-400 text-sm font-extrabold shrink-0">
                            {{ strtoupper(substr($previewPevaluacion->profesor?->name ?? '?', 0, 1)) }}{{ strtoupper(substr($previewPevaluacion->profesor?->lastname ?? '', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-white/5 border border-white/10 text-gray-400">#{{ $previewPevaluacion->id }}</span>
                                @if($previewPevaluacion->status_official)
                                    <span class="inline-flex items-center px-2 py-0.5 bg-emerald-500/10 text-emerald-400 text-[10px] font-bold rounded-md border border-emerald-500/20">Oficial</span>
                                @endif
                                @if($previewPevaluacion->status_note_report)
                                    <span class="inline-flex items-center px-2 py-0.5 bg-blue-500/10 text-blue-400 text-[10px] font-bold rounded-md border border-blue-500/20">En Inf. Notas</span>
                                @endif
                                @if($previewLapsoClosed)
                                    <span class="inline-flex items-center px-2 py-0.5 bg-red-500/10 text-red-400 text-[10px] font-bold rounded-md border border-red-500/20">Lapso Cerrado</span>
                                @endif
                            </div>
                            <h3 class="text-base font-extrabold text-white mt-1.5 truncate">{{ $previewPevaluacion->profesor?->full_name ?? 'Sin docente asignado' }}</h3>
                            <p class="text-xs text-gray-400 truncate">{{ $previewPevaluacion->pensum?->asignatura?->full_name ?? '—' }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closePreview"
                        class="p-2 rounded-xl bg-white/5 hover:bg-red-500/15 border border-white/10 hover:border-red-500/25 text-gray-400 hover:text-red-400 transition-all duration-200 shrink-0"
                        title="Cerrar" aria-label="Cerrar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="p-6 space-y-5 max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-gray-800/70 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Área de Formación</span>
                            <p class="text-sm text-gray-100 font-semibold mt-1">{{ $previewPevaluacion->pensum?->asignatura?->full_name ?? '—' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/70 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Plan de Estudio</span>
                            <p class="text-sm text-gray-100 font-semibold mt-1">{{ $previewPevaluacion->pensum?->pestudio?->full_name ?? '—' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Sección</span>
                            <p class="text-sm text-gray-200 font-medium mt-1">{{ $previewPevaluacion->seccion?->full_name ?? '—' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Momento</span>
                            <p class="text-sm text-gray-200 font-medium mt-1">{{ $previewPevaluacion->lapso?->full_name ?? '—' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Actividades</span>
                            <p class="text-sm text-emerald-400 font-bold mt-1">{{ $previewPevaluacion->activities_count }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Tipo de Nota</span>
                            <p class="text-sm text-gray-200 font-medium mt-1">{{ $previewPevaluacion->nota_type ?? '—' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Escala</span>
                            <p class="text-sm text-gray-200 font-medium mt-1">{{ $previewPevaluacion->escala?->name ?? '—' }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Grupo Estable</span>
                            <p class="text-sm text-gray-200 font-medium mt-1">{{ $previewPevaluacion->grupoEstable?->name ?? '—' }}</p>
                        </div>
                    </div>

                    @if($previewPevaluacion->objetivo || $previewPevaluacion->description || $previewPevaluacion->observations || $previewPevaluacion->category)
                        <div class="space-y-3 pt-1 border-t border-white/5">
                            @if($previewPevaluacion->objetivo)
                                <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Objetivo</span>
                                    <p class="text-sm text-gray-300 mt-1">{{ $previewPevaluacion->objetivo }}</p>
                                </div>
                            @endif
                            @if($previewPevaluacion->description)
                                <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Descripción</span>
                                    <p class="text-sm text-gray-300 mt-1">{{ $previewPevaluacion->description }}</p>
                                </div>
                            @endif
                            @if($previewPevaluacion->observations)
                                <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Observaciones</span>
                                    <p class="text-sm text-gray-300 mt-1">{{ $previewPevaluacion->observations }}</p>
                                </div>
                            @endif
                            @if($previewPevaluacion->category)
                                <div class="p-3.5 rounded-xl bg-gray-800/50 border border-white/5">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-500">Categoría</span>
                                    <p class="text-sm text-gray-300 mt-1">{{ $previewPevaluacion->category }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Footer sólido --}}
                <div class="flex items-center justify-end gap-2 px-6 py-4 bg-gray-950/70 border-t border-white/10">
                    @if(!$previewLapsoClosed)
                        <button type="button" wire:click="edit({{ $previewPevaluacion->id }})"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20 text-xs font-bold transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Editar
                        </button>
                    @endif
                    <x-button flat label="Cerrar" wire:click="closePreview" />
                </div>
            </div>
        @endif
    </x-modal>

    <!-- ===== MODAL: Formulario Crear/Editar ===== -->
    <x-modal-card title="{{ $form->isEditing ? 'Editar Carga Académica' : 'Nueva Carga Académica' }}" blur="lg" wire:model="modeForm" max-width="7xl" persistent class="border border-white/10 rounded-xl bg-gray-900 dark:bg-gray-900">
        <x-slot name="action">
            <button type="button" x-on:click="close"
                class="cursor-pointer p-1.5 rounded-full hover:bg-red-500/10 text-gray-400 hover:text-red-400 transition-all duration-200"
                tabindex="-1" title="Cerrar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </x-slot>
        <div x-data="{ activeTab: 1 }" class="space-y-6">
            {{-- CSS override: WireUI limita a 7xl (1280px) -> forzamos viewport completo --}}
            <style>
                .sm\:max-w-2xl, .sm\:max-w-7xl {
                    max-width: 65vw !important;
                    width: 65vw !important;
                }
            </style>
            @if($errors->any())
                <div class="bg-red-500/10 border border-red-500/20 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-red-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <p class="text-red-300 text-sm font-bold mb-1">Hay errores en el formulario</p>
                            <ul class="text-red-400 text-xs space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>• {{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Nav Tabs --}}
            <nav class="flex overflow-x-auto border-b border-white/5">
                <button type="button" @click="activeTab = 1"
                    :class="activeTab === 1 ? 'text-cyan-400 border-cyan-500 bg-cyan-500/5' : 'text-gray-500 border-transparent hover:text-gray-300 hover:border-gray-600'"
                    class="flex-1 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest transition-all duration-200 border-b-2 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 inline mr-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Vinculación
                </button>
                <button type="button" @click="activeTab = 2"
                    :class="activeTab === 2 ? 'text-cyan-400 border-cyan-500 bg-cyan-500/5' : 'text-gray-500 border-transparent hover:text-gray-300 hover:border-gray-600'"
                    class="flex-1 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest transition-all duration-200 border-b-2 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 inline mr-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Docente
                </button>
                <button type="button" @click="activeTab = 3"
                    :class="activeTab === 3 ? 'text-cyan-400 border-cyan-500 bg-cyan-500/5' : 'text-gray-500 border-transparent hover:text-gray-300 hover:border-gray-600'"
                    class="flex-1 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest transition-all duration-200 border-b-2 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 inline mr-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37a1.724 1.724 0 002.572-1.065z"/>
                    </svg>
                    Configuración
                </button>
                <button type="button" @click="activeTab = 4"
                    :class="activeTab === 4 ? 'text-cyan-400 border-cyan-500 bg-cyan-500/5' : 'text-gray-500 border-transparent hover:text-gray-300 hover:border-gray-600'"
                    class="flex-1 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest transition-all duration-200 border-b-2 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 inline mr-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                    </svg>
                    Descripción
                </button>
            </nav>

            {{-- Tab 1: Vinculación Académica --}}
            <div x-show="activeTab === 1" x-cloak>
                <h3 class="text-sm font-bold text-emerald-400 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Vinculación Académica
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Plan de Estudio *</label>
                        <select wire:model.live="form.pestudio_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($pestudios as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('form.pestudio_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Grado/Año *</label>
                        <select wire:model.live="form.grado_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($grados as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @if(empty($grados) && $form->pestudio_id)
                            <p class="text-amber-400 text-[10px] mt-1">No hay grados activos para este plan.</p>
                        @endif
                        @error('form.grado_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Sección *</label>
                        <select wire:model="form.seccion_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($secciones as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @if(empty($secciones) && $form->grado_id)
                            <p class="text-amber-400 text-[10px] mt-1">No hay secciones activas para este grado.</p>
                        @endif
                        @error('form.seccion_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Área de Formación (Pensum) *</label>
                        <select wire:model="form.pensum_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($pensums as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @if(empty($pensums) && $form->grado_id)
                            <p class="text-amber-400 text-[10px] mt-1">No hay pensums activos para este grado.</p>
                        @endif
                        @error('form.pensum_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Tab 2: Docente --}}
            <div x-show="activeTab === 2" x-cloak>
                <h3 class="text-sm font-bold text-emerald-400 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Docente y Configuración
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Profesor *</label>
                        <select wire:model="form.profesor_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($profesors as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('form.profesor_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Momento (Lapso) *</label>
                        <select wire:model="form.lapso_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($lapsos as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('form.lapso_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Tipo de Nota</label>
                        <select wire:model="form.nota_type"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="ACUMULATIVA">Acumulativa</option>
                            <option value="PROMEDIADA">Promediada</option>
                        </select>
                        @error('form.nota_type') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Escala de Notas</label>
                        <select wire:model="form.escala_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($escalas as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('form.escala_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Grupo Estable</label>
                        <select wire:model="form.grupo_estable_id"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all">
                            <option value="">Seleccione...</option>
                            @foreach($grupos_estables as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('form.grupo_estable_id') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Tab 3: Configuración --}}
            <div x-show="activeTab === 3" x-cloak>
                <h3 class="text-sm font-bold text-emerald-400 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37a1.724 1.724 0 002.572-1.065z"></path>
                    </svg>
                    Configuración
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" wire:model="form.status_official" value="1"
                                {{ $form->status_official ? 'checked' : '' }}
                                class="w-4 h-4 text-emerald-500 bg-white/5 border-white/10 rounded focus:ring-emerald-500/50 focus:ring-2">
                            <span class="text-xs text-gray-300 group-hover:text-white transition-colors">Documento oficial</span>
                        </label>
                        @error('form.status_official') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" wire:model="form.status_note_report" value="1"
                                {{ $form->status_note_report ? 'checked' : '' }}
                                class="w-4 h-4 text-emerald-500 bg-white/5 border-white/10 rounded focus:ring-emerald-500/50 focus:ring-2">
                            <span class="text-xs text-gray-300 group-hover:text-white transition-colors">En Informe de Notas</span>
                        </label>
                        @error('form.status_note_report') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Baremo</label>
                        <input type="text" wire:model="form.status_baremo" placeholder="Estado baremo"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
                        @error('form.status_baremo') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Tab 4: Descripción --}}
            <div x-show="activeTab === 4" x-cloak>
                <h3 class="text-sm font-bold text-emerald-400 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                    </svg>
                    Descripción
                </h3>
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Objetivo</label>
                        <input type="text" wire:model="form.objetivo" placeholder="Objetivo general de la asignación"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
                        @error('form.objetivo') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Descripción</label>
                        <input type="text" wire:model="form.description" placeholder="Descripción de la asignación"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
                        @error('form.description') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Observaciones</label>
                        <input type="text" wire:model="form.observations" placeholder="Observaciones adicionales"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
                        @error('form.observations') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Categoría</label>
                        <input type="text" wire:model="form.category" placeholder="Categoría (opcional)"
                            class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 outline-none transition-all placeholder:text-gray-600">
                        @error('form.category') <p class="text-red-400 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <x-slot name="footer">
            <div class="flex justify-end gap-x-4">
                <x-button flat label="Cancelar" x-on:click="$wire.modeForm = false" />
                <x-button primary label="{{ $form->isEditing ? 'Actualizar Asignación' : 'Guardar Asignación' }}" wire:click="save" spinner="save" />
            </div>
        </x-slot>
    </x-modal-card>

    <!-- ===== MODAL: Asistente de Réplica de Carga Académica (Momento 1 → Momento 2) ===== -->
    <x-modal-card title="Asistente de Réplica de Carga Académica" blur="lg" wire:model="modeReplicate" max-width="7xl" persistent class="border border-white/10 rounded-xl bg-gray-900 dark:bg-gray-900">
        <x-slot name="action">
            <button type="button" wire:click="closeReplicateWizard"
                class="cursor-pointer p-1.5 rounded-full hover:bg-red-500/10 text-gray-400 hover:text-red-400 transition-all duration-200"
                tabindex="-1" title="Cerrar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </x-slot>

        <div class="space-y-5">
            {{-- Stepper --}}
            <div class="flex items-center gap-1.5">
                @foreach([1 => 'Origen y Alcance', 2 => 'Reglas y Opciones', 3 => 'Vista Previa', 4 => 'Resultado'] as $n => $label)
                    <button type="button" wire:click="repGoToStep({{ $n }})"
                        @disabled($n === 4 && !$repResult)
                        class="flex-1 flex items-center justify-center gap-1.5 px-2 py-2 rounded-lg border text-[10px] font-bold uppercase tracking-widest transition-all disabled:opacity-40 disabled:cursor-not-allowed
                        {{ $repStep === $n ? 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30' : ($repStep > $n ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-white/5 text-gray-500 border-white/5 hover:text-gray-300') }}">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px] {{ $repStep === $n ? 'bg-cyan-500 text-gray-950 font-black' : ($repStep > $n ? 'bg-emerald-500 text-gray-950 font-black' : 'bg-white/10 text-gray-400') }}">{{ $n }}</span>
                        <span class="hidden sm:inline">{{ $label }}</span>
                    </button>
                    @if($n < 4)
                        <div class="w-2 h-px {{ $repStep > $n ? 'bg-emerald-500' : 'bg-white/10' }}"></div>
                    @endif
                @endforeach
            </div>

            {{-- PASO 1: Origen y Alcance --}}
            @if($repStep === 1)
                <div class="space-y-5">
                    <div class="p-3.5 rounded-lg border border-cyan-500/20 bg-cyan-500/5 text-xs text-cyan-200">
                        Replica la carga académica (asignación de docentes, secciones y áreas de formación) desde el <strong>Momento origen</strong> hacia el <strong>Momento destino</strong>. La carga origen nunca se modifica.
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Momento Origen *</label>
                            <select wire:model.live="repFromLapsoId"
                                class="w-full bg-white/5 border border-white/10 text-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all">
                                @foreach($lapsos as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('repFromLapsoId') <p class="text-red-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Momento Destino *</label>
                            <select wire:model.live="repToLapsoId"
                                class="w-full bg-white/5 border border-white/10 text-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all">
                                @foreach($lapsos as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('repToLapsoId') <p class="text-red-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="border-t border-white/5 pt-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-3">Alcance (opcional — deja en "Todos" para replicar toda la carga)</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Plan de Estudio</label>
                                <select wire:model.live="repPestudioId"
                                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all">
                                    <option value="">Todos los planes</option>
                                    @foreach($pestudios as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Profesor</label>
                                <select wire:model.live="repProfesorId"
                                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all">
                                    <option value="">Todos los profesores</option>
                                    @foreach($profesors as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Grado / Año</label>
                                <select wire:model.live="repGradoId" @disabled(!$repPestudioId)
                                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                    <option value="">{{ $repPestudioId ? 'Todos los grados' : 'Seleccione un plan primero' }}</option>
                                    @foreach($repGrados as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1.5">Sección</label>
                                <select wire:model.live="repSeccionId" @disabled(!$repPestudioId || !$repGradoId)
                                    class="w-full bg-white/5 border border-white/10 text-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                    <option value="">{{ !$repPestudioId ? 'Seleccione un plan' : ($repGradoId ? 'Todas las secciones' : 'Seleccione un grado') }}</option>
                                    @foreach($repSecciones as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- PASO 2: Reglas y Opciones --}}
            @if($repStep === 2)
                <div class="space-y-5">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-3">Filtros de integridad de la carga origen</p>
                        <div class="space-y-2.5">
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repOnlyPlanningModule" class="mt-0.5 w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <div>
                                    <span class="text-xs font-bold text-gray-200 block">Solo planes habilitados en Planificación</span>
                                    <span class="text-[11px] text-gray-500">Limita la réplica a planes de estudio con <code class="text-gray-400">planning_module = true</code>.</span>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repOnlyActivePensum" class="mt-0.5 w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <div>
                                    <span class="text-xs font-bold text-gray-200 block">Solo pensums activos</span>
                                    <span class="text-[11px] text-gray-500">Evita replicar áreas de formación marcadas como inactivas en el pensum.</span>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repOnlyActiveChain" class="mt-0.5 w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <div>
                                    <span class="text-xs font-bold text-gray-200 block">Solo cadena académica vigente y activa</span>
                                    <span class="text-[11px] text-gray-500">Requiere profesor, sección, grado y plan de estudio activos (<code class="text-gray-400">status_active = true</code>).</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-white/5 pt-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-3">Política ante cargas ya existentes en destino</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-all {{ $repOnConflict === 'skip' ? 'border-cyan-500/40 bg-cyan-500/10' : 'border-white/10 bg-white/[0.02]' }}">
                                <input type="radio" wire:model.live="repOnConflict" value="skip" class="mt-0.5 w-4 h-4 text-cyan-500 focus:ring-cyan-500/50">
                                <div>
                                    <span class="text-xs font-bold text-gray-200 block">Omitir existentes (Recomendado)</span>
                                    <span class="text-[11px] text-gray-400">Idempotente: si ya existe la combinación sección + área + grupo estable en el destino, no se modifica.</span>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-all {{ $repOnConflict === 'update_profesor' ? 'border-amber-500/40 bg-amber-500/10' : 'border-white/10 bg-white/[0.02]' }}">
                                <input type="radio" wire:model.live="repOnConflict" value="update_profesor" class="mt-0.5 w-4 h-4 text-amber-500 focus:ring-amber-500/50">
                                <div>
                                    <span class="text-xs font-bold text-gray-200 block">Actualizar docente si cambió</span>
                                    <span class="text-[11px] text-gray-400">Si ya existe en destino pero con otro profesor, actualiza el <code class="text-gray-300">profesor_id</code> al del momento origen.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-white/5 pt-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Campos descriptivos opcionales</p>
                        <p class="text-[11px] text-gray-500 mb-3">Marca los campos que deseas conservar del momento origen; los desmarcados se inicializan en blanco.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="flex items-center gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repCopyObjetivo" class="w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <span class="text-xs font-bold text-gray-200">Objetivo</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repCopyDescription" class="w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <span class="text-xs font-bold text-gray-200">Descripción</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repCopyObservations" class="w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <span class="text-xs font-bold text-gray-200">Observaciones</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 rounded-lg border border-white/10 bg-white/[0.02] cursor-pointer hover:bg-white/[0.04] transition-colors">
                                <input type="checkbox" wire:model="repCopyCategory" class="w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <span class="text-xs font-bold text-gray-200">Categoría</span>
                            </label>
                        </div>
                    </div>
                </div>
            @endif

            {{-- PASO 3: Vista Previa y Selección --}}
            @if($repStep === 3)
                <div class="space-y-4">
                    @if($repPreviewError)
                        <div class="p-3.5 bg-red-500/10 border border-red-500/20 rounded-lg text-xs text-red-300 font-medium">
                            {{ $repPreviewError }}
                        </div>
                    @endif

                    @if($repPreview)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3 rounded-lg border border-white/10 bg-white/[0.03]">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-0.5">Origen (Lapso #{{ $repPreview['from_lapso_id'] }})</p>
                                <p class="text-xs font-bold text-white">{{ $repPreview['from_lapso_name'] }}</p>
                            </div>
                            <div class="p-3 rounded-lg border border-cyan-500/25 bg-cyan-500/5">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-cyan-400 mb-0.5">Destino (Lapso #{{ $repPreview['to_lapso_id'] }})</p>
                                <p class="text-xs font-bold text-white">{{ $repPreview['to_lapso_name'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-white/5 text-gray-300 border border-white/10">{{ $repPreview['total_source'] }} en origen</span>
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">{{ count($repPreview['to_create']) }} a crear</span>
                                <span class="px-2.5 py-1 rounded-lg bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">{{ count($repPreview['to_update']) }} a actualizar</span>
                                <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/20">{{ count($repPreview['skipped']) }} omitidas</span>
                                <span class="px-2.5 py-1 rounded-lg bg-purple-500/10 text-purple-300 border border-purple-500/20">{{ count($repSelectedIds) }} seleccionadas</span>
                            </div>
                            @if(count($repPreview['to_create']) + count($repPreview['to_update']) > 0)
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="repSelectAll" class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300 transition-colors">Seleccionar todas</button>
                                    <span class="text-gray-600">·</span>
                                    <button type="button" wire:click="repDeselectAll" class="text-[11px] font-bold text-gray-400 hover:text-gray-200 transition-colors">Ninguna</button>
                                </div>
                            @endif
                        </div>

                        @if(!empty($repPreview['by_pestudio']))
                            <div class="border border-white/10 rounded-lg overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead class="bg-white/[0.03] border-b border-white/5">
                                        <tr>
                                            <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-gray-400">Plan de Estudio</th>
                                            <th class="text-center px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-emerald-400">Crear</th>
                                            <th class="text-center px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-cyan-400">Actualizar</th>
                                            <th class="text-center px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-amber-400">Omitir</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/5">
                                        @foreach($repPreview['by_pestudio'] as $group)
                                            <tr>
                                                <td class="px-3 py-1.5 text-gray-200 font-medium">{{ $group['name'] }}</td>
                                                <td class="px-3 py-1.5 text-center font-mono text-emerald-400">{{ $group['to_create'] }}</td>
                                                <td class="px-3 py-1.5 text-center font-mono text-cyan-400">{{ $group['to_update'] }}</td>
                                                <td class="px-3 py-1.5 text-center font-mono text-amber-400">{{ $group['skipped'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="max-h-64 overflow-y-auto border border-white/10 rounded-lg divide-y divide-white/5">
                            @forelse($repPreview['to_create'] as $row)
                                <label class="flex items-start gap-2.5 px-3 py-2 hover:bg-white/[0.02] cursor-pointer">
                                    <input type="checkbox" wire:model.live="repSelectedIds" value="{{ $row['id'] }}"
                                        class="mt-0.5 w-4 h-4 text-emerald-500 bg-white/5 border-white/10 rounded focus:ring-emerald-500/50">
                                    <span class="mt-0.5 inline-flex items-center justify-center px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-400 text-[9px] font-bold uppercase shrink-0">Crear</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-white truncate">#{{ $row['id'] }} · {{ $row['label'] }}</p>
                                        <p class="text-[11px] text-gray-400 truncate">{{ $row['profesor'] }} · {{ $row['pestudio'] }}</p>
                                    </div>
                                </label>
                            @empty
                                @if(empty($repPreview['to_update']))
                                    <p class="text-xs text-gray-400 text-center py-4">No hay cargas pendientes por crear ni actualizar en el momento destino.</p>
                                @endif
                            @endforelse

                            @foreach($repPreview['to_update'] as $row)
                                <label class="flex items-start gap-2.5 px-3 py-2 hover:bg-white/[0.02] cursor-pointer">
                                    <input type="checkbox" wire:model.live="repSelectedIds" value="{{ $row['id'] }}"
                                        class="mt-0.5 w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                    <span class="mt-0.5 inline-flex items-center justify-center px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-400 text-[9px] font-bold uppercase shrink-0">Docente</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-white truncate">#{{ $row['id'] }} → #{{ $row['target_id'] }} · {{ $row['label'] }}</p>
                                        <p class="text-[11px] text-gray-400 truncate">{{ $row['old_profesor'] }} → <span class="text-cyan-300">{{ $row['profesor'] }}</span></p>
                                    </div>
                                </label>
                            @endforeach

                            @foreach($repPreview['skipped'] as $row)
                                <div class="flex items-start gap-2.5 px-3 py-2 opacity-60">
                                    <span class="mt-0.5 inline-flex items-center justify-center px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-400 text-[9px] font-bold uppercase shrink-0">Omitir</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-medium text-gray-300 truncate">#{{ $row['id'] }} · {{ $row['label'] }}</p>
                                        <p class="text-[11px] text-gray-500 truncate">{{ $row['profesor'] }} · {{ $row['reason'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @error('repSelectedIds') <p class="text-xs text-red-400 font-medium">{{ $message }}</p> @enderror

                        @if(count($repPreview['to_create']) + count($repPreview['to_update']) > 0)
                            <label class="flex items-start gap-2.5 p-3 rounded-lg border border-amber-500/30 bg-amber-500/5 cursor-pointer">
                                <input type="checkbox" wire:model="repConfirm" class="mt-0.5 w-4 h-4 text-cyan-500 bg-white/5 border-white/10 rounded focus:ring-cyan-500/50">
                                <span class="text-xs text-amber-200">Confirmo la réplica de las <strong>{{ count($repSelectedIds) }}</strong> carga(s) seleccionada(s) hacia <strong>{{ $repPreview['to_lapso_name'] }}</strong>. La operación es transaccional e idempotente por sección + área + grupo estable.</span>
                            </label>
                            @error('repConfirm') <p class="text-xs text-red-400 font-medium">{{ $message }}</p> @enderror
                        @endif
                    @endif
                </div>
            @endif

            {{-- PASO 4: Resultado --}}
            @if($repStep === 4 && $repResult)
                <div class="space-y-4">
                    <div class="p-4 rounded-lg border border-emerald-500/25 bg-emerald-500/5 text-center">
                        <p class="text-sm font-black text-emerald-400">¡Réplica de Carga Académica Completada!</p>
                        <p class="text-xs text-gray-300 mt-1">{{ $repResult['from_lapso_name'] }} → {{ $repResult['to_lapso_name'] }}</p>
                        <div class="flex flex-wrap justify-center gap-2 mt-3 text-[11px] font-bold">
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">{{ $repResult['created'] }} creadas</span>
                            <span class="px-2.5 py-1 rounded-lg bg-cyan-500/15 text-cyan-400 border border-cyan-500/20">{{ $repResult['updated'] }} docente actualizado</span>
                            <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-400 border border-amber-500/20">{{ $repResult['skipped'] }} omitidas</span>
                        </div>
                    </div>

                    <div class="max-h-56 overflow-y-auto border border-white/10 rounded-lg divide-y divide-white/5">
                        @foreach($repResult['details'] as $detail)
                            <div class="px-3 py-1.5 text-xs flex items-center justify-between gap-2 {{ $detail['status'] === 'created' ? 'text-gray-200' : ($detail['status'] === 'updated' ? 'text-cyan-300' : 'text-gray-500') }}">
                                <span class="truncate">
                                    @if($detail['status'] === 'created')
                                        ✓ #{{ $detail['source_id'] }} → #{{ $detail['target_id'] }} · {{ $detail['label'] }}
                                    @elseif($detail['status'] === 'updated')
                                        ↻ #{{ $detail['source_id'] }} → #{{ $detail['target_id'] }} · {{ $detail['label'] }} ({{ $detail['old_profesor'] }} → {{ $detail['profesor'] }})
                                    @elseif($detail['status'] === 'unselected')
                                        − #{{ $detail['source_id'] }} · {{ $detail['label'] }} (desmarcada)
                                    @else
                                        → #{{ $detail['source_id'] }} · {{ $detail['label'] }} ({{ $detail['reason'] ?? 'omitida' }})
                                    @endif
                                </span>
                                <span class="text-[11px] text-gray-400 shrink-0">{{ $detail['profesor'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <x-slot name="footer">
            <div class="flex justify-between gap-3">
                <x-button flat label="Cerrar" wire:click="closeReplicateWizard" />
                <div class="flex gap-2">
                    @if($repStep === 1)
                        <x-button primary label="Siguiente →" wire:click="repGoToStep(2)" />
                    @elseif($repStep === 2)
                        <x-button flat label="← Atrás" wire:click="repGoToStep(1)" />
                        <x-button primary label="Vista Previa" wire:click="loadReplicatePreview" spinner="loadReplicatePreview" />
                    @elseif($repStep === 3)
                        <x-button flat label="← Atrás" wire:click="repGoToStep(2)" />
                        @if($repPreview && (count($repPreview['to_create']) + count($repPreview['to_update']) > 0))
                            <x-button primary label="Replicar Ahora" wire:click="runReplicate" spinner="runReplicate" />
                        @endif
                    @elseif($repStep === 4)
                        <x-button flat label="Ver Momento Destino" wire:click="viewReplicatedTargetLapso" />
                        <x-button primary label="Listo" wire:click="closeReplicateWizard" />
                    @endif
                </div>
            </div>
        </x-slot>
    </x-modal-card>

    <!-- Floating Loading State — pevaluacions (transparencia backdrop-blur) -->
    <div wire:loading.flex
         class="fixed bottom-6 right-6 z-[80] hidden items-center gap-2.5 px-5 py-3 bg-white/65 dark:bg-gray-900/40 backdrop-blur-xl border border-gray-200/40 dark:border-white/10 rounded-full shadow-2xl shadow-black/20 dark:shadow-black/40 opacity-95">
        <svg class="w-4 h-4 animate-spin text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        <span class="text-xs font-bold uppercase tracking-widest text-gray-700 dark:text-gray-200">Cargando ...</span>
    </div>
</div>
