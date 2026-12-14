<?php

namespace App\Livewire\Admin\Binnacle;

use App\Models\BinnacleEntry;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Log de URLs visitadas por los usuarios, a partir de las entradas de la
 * bitácora (`event_type = 'access'`). No crea modelos nuevos: reutiliza
 * `BinnacleEntry` y agrega en memoria.
 */
class UrlLogComponent extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $range = '7d';

    #[Url(history: true)]
    public ?string $search = null;

    /** Filas por página del listado (mismo control que /admin/users). */
    public $paginate = 15;

    /** Datos en vivo: si está activo, el chart se refresca con wire:poll. */
    public bool $live = true;

    /** Modal informativo con el listado de visitas asociadas al filtro actual. */
    public bool $showVisitsModal = false;

    /** Búsqueda rápida dentro del modal de visitas. */
    public string $visitsModalSearch = '';

    /** Modal informativo con el listado de URLs distintas asociadas al filtro actual. */
    public bool $showUrlsModal = false;

    /** Búsqueda rápida dentro del modal de URLs distintas. */
    public string $urlsModalSearch = '';

    /** Modal informativo con el listado de usuarios asociados al filtro actual. */
    public bool $showUsersModal = false;

    /** Búsqueda rápida dentro del modal de usuarios asociados. */
    public string $userModalSearch = '';

    /**
     * Serie del chart: [['x' => '/ruta', 'y' => visitas], …] (top N).
     */
    public array $chartData = [];

    public const RANGES = [
        '24h' => 'Últimas 24 horas',
        '7d' => 'Últimos 7 días',
        '30d' => 'Últimos 30 días',
        '3m' => 'Últimos 3 meses',
        'all' => 'Todo el histórico',
    ];

    /** Máximo de URLs mostradas en el chart. */
    public const CHART_LIMIT = 15;

    /** Máximo de visitas detalladas mostradas en el modal de visitas. */
    public const VISITS_MODAL_LIMIT = 200;

    public function updatingPaginate(): void
    {
        $this->resetPage();
    }

    public function updatedRange(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->range = '7d';
        $this->search = null;
        $this->resetPage();
    }

    public function openVisitsModal(): void
    {
        $this->closeAllModals();
        $this->showVisitsModal = true;
    }

    public function closeVisitsModal(): void
    {
        $this->showVisitsModal = false;
        $this->visitsModalSearch = '';
    }

    public function openUrlsModal(): void
    {
        $this->closeAllModals();
        $this->showUrlsModal = true;
    }

    public function closeUrlsModal(): void
    {
        $this->showUrlsModal = false;
        $this->urlsModalSearch = '';
    }

    public function openUsersModal(): void
    {
        $this->closeAllModals();
        $this->showUsersModal = true;
    }

    public function closeUsersModal(): void
    {
        $this->showUsersModal = false;
        $this->userModalSearch = '';
    }

    private function closeAllModals(): void
    {
        $this->showVisitsModal = false;
        $this->visitsModalSearch = '';
        $this->showUrlsModal = false;
        $this->urlsModalSearch = '';
        $this->showUsersModal = false;
        $this->userModalSearch = '';
    }

    public function render()
    {
        $since = match ($this->range) {
            '24h' => now()->subDay(),
            '7d' => now()->subDays(7)->startOfDay(),
            '30d' => now()->subDays(30)->startOfDay(),
            '3m' => now()->subMonths(3)->startOfDay(),
            'all' => null,
            default => now()->subDays(7)->startOfDay(),
        };

        $rows = BinnacleEntry::query()
            ->where('event_type', 'access')
            ->whereNotNull('request_url')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($this->search, fn ($q) => $q->where('request_url', 'like', '%'.$this->search.'%'))
            ->orderByDesc('created_at')
            ->limit(10000)
            ->get(['id', 'request_url', 'request_method', 'subject_id', 'subject_identifier', 'created_at']);

        $urls = $rows
            ->groupBy(fn (BinnacleEntry $entry): string => $this->normalizePath($entry->request_url))
            ->map(function (Collection $group, string $path): object {
                return (object) [
                    'path' => $path,
                    'visits' => $group->count(),
                    'users' => $group->pluck('subject_id')->filter()->unique()->count(),
                    'methods' => $group->pluck('request_method')->filter()->unique()->sort()->values()->all(),
                    'last_visit' => $group->max('created_at'),
                ];
            })
            ->sortByDesc('visits')
            ->values();

        $this->chartData = $urls->take(self::CHART_LIMIT)->map(fn ($url): array => [
            'x' => $url->path,
            'y' => $url->visits,
        ])->all();

        $summary = [
            'visits' => $rows->count(),
            'urls' => $urls->count(),
            'users' => $rows->pluck('subject_id')->filter()->unique()->count(),
        ];

        $associatedVisitsData = $this->showVisitsModal
            ? $this->buildAssociatedVisits($rows)
            : ['items' => collect(), 'total' => 0];

        $associatedUrls = $this->showUrlsModal
            ? $this->buildAssociatedUrls($urls)
            : collect();

        $associatedUsers = $this->showUsersModal
            ? $this->buildAssociatedUsers($rows)
            : collect();

        $page = $this->getPage();
        $perPage = max(1, (int) $this->paginate);
        $paginatedUrls = new LengthAwarePaginator(
            $urls->forPage($page, $perPage)->values(),
            $urls->count(),
            $perPage,
            $page,
            ['path' => request()->url()],
        );

        return view('livewire.admin.binnacle.url-log-component', [
            'urls' => $paginatedUrls,
            'summary' => $summary,
            'associatedVisits' => $associatedVisitsData['items'],
            'associatedVisitsTotal' => $associatedVisitsData['total'],
            'associatedUrls' => $associatedUrls,
            'associatedUsers' => $associatedUsers,
        ]);
    }

    /**
     * Construye el listado de visitas individuales asociadas a las entradas visibles.
     *
     * @return array{items: Collection, total: int}
     */
    private function buildAssociatedVisits(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return ['items' => collect(), 'total' => 0];
        }

        $userIds = $rows->pluck('subject_id')->filter()->unique()->values()->all();
        $usersById = empty($userIds)
            ? collect()
            : User::query()->whereIn('id', $userIds)->get(['id', 'username', 'email'])->keyBy('id');

        $needle = mb_strtolower(trim($this->visitsModalSearch));

        $mapped = $rows->map(function (BinnacleEntry $entry) use ($usersById): object {
            $user = $entry->subject_id ? $usersById->get($entry->subject_id) : null;
            $username = $user?->username ?? ($entry->subject_identifier ?: ($entry->subject_id ? "Usuario #{$entry->subject_id}" : 'Invitado'));

            return (object) [
                'id' => $entry->id,
                'path' => $this->normalizePath($entry->request_url),
                'request_url' => $entry->request_url,
                'method' => $entry->request_method ?: '—',
                'user_id' => $entry->subject_id ? (int) $entry->subject_id : null,
                'username' => $username,
                'email' => $user?->email,
                'created_at' => $entry->created_at,
            ];
        });

        if ($needle !== '') {
            $mapped = $mapped->filter(function (object $visit) use ($needle): bool {
                return str_contains(mb_strtolower((string) $visit->path), $needle)
                    || str_contains(mb_strtolower((string) $visit->method), $needle)
                    || str_contains(mb_strtolower((string) $visit->username), $needle)
                    || str_contains(mb_strtolower((string) ($visit->email ?? '')), $needle);
            })->values();
        }

        return [
            'items' => $mapped->take(self::VISITS_MODAL_LIMIT)->values(),
            'total' => $mapped->count(),
        ];
    }

    /**
     * Construye el listado de URLs distintas filtradas dentro del modal.
     */
    private function buildAssociatedUrls(Collection $urls): Collection
    {
        $needle = mb_strtolower(trim($this->urlsModalSearch));

        if ($needle === '') {
            return $urls;
        }

        return $urls->filter(function (object $url) use ($needle): bool {
            if (str_contains(mb_strtolower((string) $url->path), $needle)) {
                return true;
            }

            foreach ($url->methods as $method) {
                if (str_contains(mb_strtolower((string) $method), $needle)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * Construye el listado agregado de usuarios asociados a las entradas visibles.
     */
    private function buildAssociatedUsers(Collection $rows): Collection
    {
        $grouped = $rows
            ->filter(fn (BinnacleEntry $entry): bool => ! empty($entry->subject_id))
            ->groupBy('subject_id');

        if ($grouped->isEmpty()) {
            return collect();
        }

        $usersById = User::query()
            ->whereIn('id', $grouped->keys()->all())
            ->get(['id', 'username', 'email'])
            ->keyBy('id');

        $needle = mb_strtolower(trim($this->userModalSearch));

        return $grouped
            ->map(function (Collection $group, $userId) use ($usersById): object {
                $user = $usersById->get($userId);
                $fallbackIdentifier = $group->pluck('subject_identifier')->filter()->first();

                return (object) [
                    'id' => (int) $userId,
                    'username' => $user?->username ?? ($fallbackIdentifier ?: "Usuario #{$userId}"),
                    'email' => $user?->email,
                    'visits' => $group->count(),
                    'urls' => $group
                        ->map(fn (BinnacleEntry $entry): string => $this->normalizePath($entry->request_url))
                        ->unique()
                        ->count(),
                    'last_visit' => $group->max('created_at'),
                ];
            })
            ->when($needle !== '', fn (Collection $items) => $items->filter(function (object $item) use ($needle): bool {
                return str_contains(mb_strtolower((string) $item->username), $needle)
                    || str_contains(mb_strtolower((string) ($item->email ?? '')), $needle)
                    || str_contains((string) $item->id, $needle);
            }))
            ->sortBy([
                ['visits', 'desc'],
                ['username', 'asc'],
            ])
            ->values();
    }

    /**
     * Normaliza una URL completa a su ruta (path), para agrupar visitas.
     */
    private function normalizePath(?string $url): string
    {
        if (! $url) {
            return '(sin URL)';
        }

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    #[Layout('layouts.dashboard')]
    public function layout() {}
}
