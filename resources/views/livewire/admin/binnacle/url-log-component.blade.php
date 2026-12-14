<div class="fade-in">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-8">
        <div>
            <h1 class="text-lg font-extrabold text-white mb-1">Log de URLs visitadas</h1>
            <p class="text-sky-400 font-medium text-sm">Rutas accedidas por los usuarios, extraídas de la bitácora (event_type = access).</p>
        </div>
        <div class="text-sm text-gray-400">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/5 border border-white/10 rounded-lg">
                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                </svg>
                {{ number_format($summary['visits']) }} visita(s) · {{ number_format($summary['urls']) }} URL(s)
            </span>
        </div>
    </div>

    <!-- Buscador -->
    <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 rounded-lg p-4 mb-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[14rem]">
                <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1">Buscar URL</label>
                <input type="search" wire:model.live.debounce.300ms="search"
                       placeholder="Ej: /admin, /app/planning, login…"
                       class="w-full bg-gray-800/60 border border-white/10 rounded-lg px-3 py-2 text-sm text-gray-200 placeholder-gray-500 focus:border-sky-500 focus:outline-none">
            </div>
            @if($range !== '7d' || $search)
                <div>
                    <button type="button" wire:click="clearFilters"
                            class="px-3 py-2 rounded-lg text-sm font-medium bg-white/5 border border-white/10 text-gray-300 hover:bg-white/10 transition-colors">
                        Limpiar filtros
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <button type="button"
                wire:click="openVisitsModal"
                class="w-full text-left bg-gray-900/40 backdrop-blur-md border border-white/5 hover:border-sky-500/30 hover:bg-gray-900/60 rounded-lg p-4 transition-colors group focus:outline-none focus:ring-2 focus:ring-sky-500/40">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Visitas</p>
                    <p class="text-2xl font-extrabold text-sky-400">{{ number_format($summary['visits']) }}</p>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-sky-500 text-gray-950 text-[10px] font-bold uppercase tracking-wider group-hover:bg-sky-400 transition-colors">
                    Ver listado
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </span>
            </div>
        </button>
        <button type="button"
                wire:click="openUrlsModal"
                class="w-full text-left bg-gray-900/40 backdrop-blur-md border border-white/5 hover:border-emerald-500/30 hover:bg-gray-900/60 rounded-lg p-4 transition-colors group focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">URLs distintas</p>
                    <p class="text-2xl font-extrabold text-emerald-400">{{ number_format($summary['urls']) }}</p>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-emerald-500 text-gray-950 text-[10px] font-bold uppercase tracking-wider group-hover:bg-emerald-400 transition-colors">
                    Ver listado
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </span>
            </div>
        </button>
        <button type="button"
                wire:click="openUsersModal"
                class="w-full text-left bg-gray-900/40 backdrop-blur-md border border-white/5 hover:border-amber-500/30 hover:bg-gray-900/60 rounded-lg p-4 transition-colors group focus:outline-none focus:ring-2 focus:ring-amber-500/40">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Usuarios</p>
                    <p class="text-2xl font-extrabold text-amber-400">{{ number_format($summary['users']) }}</p>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-amber-500 text-gray-950 text-[10px] font-bold uppercase tracking-wider group-hover:bg-amber-400 transition-colors">
                    Ver listado
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </span>
            </div>
        </button>
    </div>

    <!-- Chart -->
    <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 rounded-lg p-4 mb-4"
         @if($live) wire:poll.visible.5000ms @endif>
        <div class="flex flex-col gap-3 mb-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-sky-500/10 border border-sky-500/30 flex items-center justify-center text-sky-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white uppercase tracking-wider">Top {{ \App\Livewire\Admin\Binnacle\UrlLogComponent::CHART_LIMIT }} URLs más visitadas</h3>
                    <p class="text-xs text-gray-500">Según el rango seleccionado</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- macOS segmented control (NSSegmentedControl): botones unidos, uno activo. --}}
                @php
                    $rangeShort = ['24h' => '24h', '7d' => '7d', '30d' => '30d', '3m' => '3m', 'all' => 'Todo'];
                @endphp
                <div role="radiogroup" aria-label="Rango de fechas del chart"
                     class="inline-flex overflow-hidden rounded-lg border border-white/10 bg-gray-800/60 p-0.5 shadow-inner">
                    @foreach(\App\Livewire\Admin\Binnacle\UrlLogComponent::RANGES as $value => $label)
                        @php $isActive = $range === $value; @endphp
                        <button type="button"
                                role="radio"
                                aria-checked="{{ $isActive ? 'true' : 'false' }}"
                                title="{{ $label }}"
                                wire:click="$set('range', '{{ $value }}')"
                                class="min-w-[3rem] whitespace-nowrap rounded-[7px] px-3 py-1.5 text-xs font-bold transition-all duration-150
                                {{ $isActive
                                    ? 'bg-white text-gray-900 shadow-sm dark:bg-white/90 dark:text-gray-900'
                                    : 'text-gray-400 hover:text-gray-200' }}">
                            {{ $rangeShort[$value] ?? $label }}
                        </button>
                    @endforeach
                </div>

                {{-- Toggle datos en vivo --}}
                <button type="button"
                        wire:click="$toggle('live')"
                        aria-pressed="{{ $live ? 'true' : 'false' }}"
                        title="{{ $live ? 'Datos en vivo activados (actualización automática)' : 'Datos en vivo pausados' }}"
                        class="inline-flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-bold transition-colors
                        {{ $live
                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300 hover:bg-emerald-500/20'
                            : 'border-white/10 bg-white/5 text-gray-400 hover:bg-white/10' }}">
                    <span class="relative flex h-3.5 w-6 items-center rounded-full transition-colors {{ $live ? 'bg-emerald-500/60' : 'bg-gray-600' }}">
                        <span class="absolute h-2.5 w-2.5 rounded-full bg-white transition-all {{ $live ? 'left-[13px]' : 'left-0.5' }}"></span>
                    </span>
                    {{ $live ? 'En vivo' : 'Pausado' }}
                </button>
            </div>
        </div>
        <div wire:ignore>
            <div id="url-log-chart" class="w-full" style="min-height: 360px;"></div>
        </div>
    </div>

    <!-- Listing -->
    <div class="bg-gray-900/40 backdrop-blur-md border border-white/5 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/5 bg-gray-800/30">
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">URL</th>
                        <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Visitas</th>
                        <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Usuarios</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Métodos</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Última visita</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($urls as $url)
                        <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-200 font-mono break-all">{{ $url->path }}</td>
                            <td class="px-4 py-3 text-sm text-sky-300 font-bold text-right">{{ number_format($url->visits) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300 text-right">{{ number_format($url->users) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($url->methods as $method)
                                        <span class="px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-[10px] font-bold text-gray-400 font-mono">{{ $method }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-400 whitespace-nowrap">
                                {{ $url->last_visit ? \Carbon\Carbon::parse($url->last_visit)->format('d/m/Y H:i:s') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <p class="text-gray-400 text-sm">Sin visitas registradas en el rango seleccionado.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination-wrapper :paginator="$urls" />
    </div>

    <!-- Modal informativo de visitas registradas -->
    @if($showVisitsModal)
        <div x-data
             @keydown.escape.window="$wire.closeVisitsModal()"
             wire:click.self="closeVisitsModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="url-log-visits-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="relative w-full max-w-5xl max-h-[85vh] flex flex-col bg-gray-900 border border-white/10 rounded-xl shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between gap-4 px-6 py-4 bg-gray-900/95 border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-sky-500/10 border border-sky-500/30 flex items-center justify-center text-sky-400 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h3 id="url-log-visits-modal-title" class="text-base font-bold text-white truncate">
                                Visitas registradas
                            </h3>
                            <p class="text-xs text-gray-400 truncate">
                                {{ number_format($summary['visits']) }} visita(s) · {{ \App\Livewire\Admin\Binnacle\UrlLogComponent::RANGES[$range] ?? $range }}
                                @if($search)
                                    · Filtro: <span class="font-mono text-sky-300">{{ $search }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button"
                            wire:click="closeVisitsModal"
                            aria-label="Cerrar modal"
                            class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-white/5 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Buscador interno -->
                <div class="px-6 py-3 bg-gray-800/30 border-b border-white/5">
                    <input type="search"
                           wire:model.live.debounce.250ms="visitsModalSearch"
                           placeholder="Filtrar por URL, método o usuario…"
                           class="w-full bg-gray-800/70 border border-white/10 rounded-lg px-3 py-2 text-sm text-gray-200 placeholder-gray-500 focus:border-sky-500/60 focus:outline-none">
                </div>

                <!-- Body -->
                <div class="overflow-y-auto flex-1">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-gray-900/95 backdrop-blur border-b border-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Fecha</th>
                                <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Método</th>
                                <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">URL</th>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($associatedVisits as $visit)
                                <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-3 text-xs text-gray-400 whitespace-nowrap">
                                        {{ $visit->created_at ? \Carbon\Carbon::parse($visit->created_at)->format('d/m/Y H:i:s') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-[10px] font-bold text-gray-300 font-mono">
                                            {{ $visit->method }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-sky-300 font-mono break-all" title="{{ $visit->request_url }}">
                                        {{ $visit->path }}
                                    </td>
                                    <td class="px-6 py-3 whitespace-nowrap">
                                        @if($visit->user_id)
                                            <a href="{{ route('admin.binnacle.timeline', ['userId' => $visit->user_id]) }}"
                                               class="text-sm font-medium text-gray-200 hover:text-sky-300 transition-colors">
                                                {{ $visit->username }}
                                            </a>
                                            <span class="text-[11px] font-mono text-gray-500">#{{ $visit->user_id }}</span>
                                        @else
                                            <span class="text-sm text-gray-400">{{ $visit->username }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-400">
                                        @if($visitsModalSearch !== '')
                                            No se encontraron visitas que coincidan con "{{ $visitsModalSearch }}".
                                        @else
                                            Sin visitas registradas en el rango seleccionado.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between gap-3 px-6 py-3 bg-gray-900/95 border-t border-white/10">
                    <p class="text-xs text-gray-500">
                        Mostrando {{ number_format($associatedVisits->count()) }} de {{ number_format($associatedVisitsTotal) }} visita(s)
                        @if($associatedVisitsTotal > \App\Livewire\Admin\Binnacle\UrlLogComponent::VISITS_MODAL_LIMIT)
                            (últimas {{ number_format(\App\Livewire\Admin\Binnacle\UrlLogComponent::VISITS_MODAL_LIMIT) }})
                        @endif
                    </p>
                    <button type="button"
                            wire:click="closeVisitsModal"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider bg-white/5 hover:bg-white/10 border border-white/10 text-gray-300 transition-colors">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal informativo de URLs distintas -->
    @if($showUrlsModal)
        <div x-data
             @keydown.escape.window="$wire.closeUrlsModal()"
             wire:click.self="closeUrlsModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="url-log-urls-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="relative w-full max-w-5xl max-h-[85vh] flex flex-col bg-gray-900 border border-white/10 rounded-xl shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between gap-4 px-6 py-4 bg-gray-900/95 border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h3 id="url-log-urls-modal-title" class="text-base font-bold text-white truncate">
                                URLs distintas
                            </h3>
                            <p class="text-xs text-gray-400 truncate">
                                {{ number_format($summary['urls']) }} URL(s) · {{ \App\Livewire\Admin\Binnacle\UrlLogComponent::RANGES[$range] ?? $range }}
                                @if($search)
                                    · Filtro: <span class="font-mono text-sky-300">{{ $search }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button"
                            wire:click="closeUrlsModal"
                            aria-label="Cerrar modal"
                            class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-white/5 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Buscador interno -->
                <div class="px-6 py-3 bg-gray-800/30 border-b border-white/5">
                    <input type="search"
                           wire:model.live.debounce.250ms="urlsModalSearch"
                           placeholder="Filtrar por ruta o método HTTP…"
                           class="w-full bg-gray-800/70 border border-white/10 rounded-lg px-3 py-2 text-sm text-gray-200 placeholder-gray-500 focus:border-emerald-500/60 focus:outline-none">
                </div>

                <!-- Body -->
                <div class="overflow-y-auto flex-1">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-gray-900/95 backdrop-blur border-b border-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">URL</th>
                                <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Visitas</th>
                                <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Usuarios</th>
                                <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Métodos</th>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Última visita</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($associatedUrls as $associatedUrl)
                                <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-3 text-sm text-emerald-300 font-mono break-all">
                                        {{ $associatedUrl->path }}
                                    </td>
                                    <td class="px-4 py-3 text-sm font-bold text-sky-300 text-right">
                                        {{ number_format($associatedUrl->visits) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-amber-300 text-right">
                                        {{ number_format($associatedUrl->users) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($associatedUrl->methods as $method)
                                                <span class="px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-[10px] font-bold text-gray-300 font-mono">{{ $method }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-3 text-xs text-gray-400 whitespace-nowrap">
                                        {{ $associatedUrl->last_visit ? \Carbon\Carbon::parse($associatedUrl->last_visit)->format('d/m/Y H:i:s') : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">
                                        @if($urlsModalSearch !== '')
                                            No se encontraron URLs que coincidan con "{{ $urlsModalSearch }}".
                                        @else
                                            Sin URLs registradas en el rango seleccionado.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between gap-3 px-6 py-3 bg-gray-900/95 border-t border-white/10">
                    <p class="text-xs text-gray-500">
                        Mostrando {{ number_format($associatedUrls->count()) }} de {{ number_format($summary['urls']) }} URL(s)
                    </p>
                    <button type="button"
                            wire:click="closeUrlsModal"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider bg-white/5 hover:bg-white/10 border border-white/10 text-gray-300 transition-colors">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal informativo de usuarios asociados -->
    @if($showUsersModal)
        <div x-data
             @keydown.escape.window="$wire.closeUsersModal()"
             wire:click.self="closeUsersModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="url-log-users-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="relative w-full max-w-4xl max-h-[85vh] flex flex-col bg-gray-900 border border-white/10 rounded-xl shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between gap-4 px-6 py-4 bg-gray-900/95 border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-amber-400 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h3 id="url-log-users-modal-title" class="text-base font-bold text-white truncate">
                                Usuarios asociados
                            </h3>
                            <p class="text-xs text-gray-400 truncate">
                                {{ number_format($summary['users']) }} usuario(s) · {{ \App\Livewire\Admin\Binnacle\UrlLogComponent::RANGES[$range] ?? $range }}
                                @if($search)
                                    · Filtro: <span class="font-mono text-sky-300">{{ $search }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button"
                            wire:click="closeUsersModal"
                            aria-label="Cerrar modal"
                            class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-white/5 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Buscador interno -->
                <div class="px-6 py-3 bg-gray-800/30 border-b border-white/5">
                    <input type="search"
                           wire:model.live.debounce.250ms="userModalSearch"
                           placeholder="Filtrar por usuario, correo o ID…"
                           class="w-full bg-gray-800/70 border border-white/10 rounded-lg px-3 py-2 text-sm text-gray-200 placeholder-gray-500 focus:border-amber-500/60 focus:outline-none">
                </div>

                <!-- Body -->
                <div class="overflow-y-auto flex-1">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-gray-900/95 backdrop-blur border-b border-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Usuario</th>
                                <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Visitas</th>
                                <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">URLs</th>
                                <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-widest text-gray-400">Última visita</th>
                                <th class="px-6 py-3 text-right text-xs font-bold uppercase tracking-widest text-gray-400">Actividad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($associatedUsers as $associatedUser)
                                <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-gray-200">{{ $associatedUser->username }}</span>
                                            <span class="text-[11px] font-mono text-gray-500">#{{ $associatedUser->id }}</span>
                                        </div>
                                        @if($associatedUser->email)
                                            <p class="text-xs text-gray-500">{{ $associatedUser->email }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm font-bold text-sky-300 text-right">
                                        {{ number_format($associatedUser->visits) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-emerald-300 text-right">
                                        {{ number_format($associatedUser->urls) }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-400 whitespace-nowrap">
                                        {{ $associatedUser->last_visit ? \Carbon\Carbon::parse($associatedUser->last_visit)->format('d/m/Y H:i:s') : '—' }}
                                    </td>
                                    <td class="px-6 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.binnacle.timeline', ['userId' => $associatedUser->id]) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-white/5 hover:bg-amber-500/15 border border-white/10 hover:border-amber-500/30 text-xs font-medium text-gray-300 hover:text-amber-300 transition-colors">
                                            Ver timeline
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">
                                        @if($userModalSearch !== '')
                                            No se encontraron usuarios que coincidan con "{{ $userModalSearch }}".
                                        @else
                                            Sin usuarios registrados en el rango seleccionado.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between gap-3 px-6 py-3 bg-gray-900/95 border-t border-white/10">
                    <p class="text-xs text-gray-500">
                        Mostrando {{ number_format($associatedUsers->count()) }} de {{ number_format($summary['users']) }} usuario(s)
                    </p>
                    <button type="button"
                            wire:click="closeUsersModal"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider bg-white/5 hover:bg-white/10 border border-white/10 text-gray-300 transition-colors">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    @script
    <script>
        let urlLogChart = null;

        async function initUrlLogChart() {
            if (window.loadApexCharts) await window.loadApexCharts();
            if (!window.ApexCharts) return;

            const el = document.getElementById('url-log-chart');
            if (!el) return;

            if (urlLogChart) urlLogChart.destroy();

            const rawData = await $wire.get('chartData') ?? [];
            const categories = rawData.map((row) => row.x);
            const values = rawData.map((row) => row.y);

            urlLogChart = new window.ApexCharts(el, {
                series: [{ name: 'Visitas', data: values }],
                chart: {
                    type: 'bar',
                    height: Math.max(260, categories.length * 26),
                    toolbar: { show: false },
                    fontFamily: 'Inter, system-ui, sans-serif',
                    animations: { enabled: true, easing: 'easeinout', speed: 400 },
                },
                plotOptions: {
                    bar: { horizontal: true, borderRadius: 4, barHeight: '70%' },
                },
                colors: ['#0ea5e9'],
                dataLabels: {
                    enabled: true,
                    style: { colors: ['#e2e8f0'], fontSize: '10px', fontWeight: 600 },
                    background: { enabled: false },
                },
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#9ca3af', fontSize: '11px', fontWeight: 600 } },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                },
                yaxis: {
                    labels: { style: { colors: '#9ca3af', fontSize: '11px', fontWeight: 600 } },
                },
                grid: { borderColor: '#37415140', strokeDashArray: 4 },
                tooltip: {
                    theme: 'dark',
                    y: { formatter: (val) => val + ' visita(s)' },
                },
                noData: {
                    text: 'Sin visitas en el rango seleccionado',
                    align: 'center',
                    verticalAlign: 'middle',
                    style: { color: '#6b7280', fontSize: '13px' },
                },
            });

            urlLogChart.render();
        }

        initUrlLogChart();
        $wire.$watch('chartData', () => initUrlLogChart());
        $wire.$watch('range', () => setTimeout(() => initUrlLogChart(), 100));
    </script>
    @endscript
</div>
