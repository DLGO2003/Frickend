@php
    /** @var \App\Enums\MediaType $activeType */
    /** @var \Illuminate\Pagination\LengthAwarePaginator<\App\Models\UserMediaTracking> $trackings */
    /** @var list<string> $availableGenres */
    /** @var array<string, int> $pillarCounts */
    /** @var array<string, int> $statusCounts */

    $pillars = [
        'movie' => ['label' => 'Películas', 'completed' => 'Vistas', 'in_progress' => null],
        'tv' => ['label' => 'Series', 'completed' => 'Vistas', 'in_progress' => 'En progreso'],
        'game' => ['label' => 'Videojuegos', 'completed' => 'Jugados', 'in_progress' => 'Jugando'],
    ];
    $currentPillarMeta = $pillars[$activeType->value];
@endphp

<section class="space-y-6" wire:key="library-section">
    {{-- Cabecera con panel glassmorphism --}}
    <div class="glass-panel flex flex-wrap items-center justify-between gap-4 p-6">
        <div class="flex items-center gap-3.5">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500/20 to-violet-500/20 text-sky-300 ring-1 ring-white/15">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-white">Biblioteca</h1>
                <p class="mt-0.5 text-sm text-slate-400">
                    Gestiona tus películas, series y videojuegos: vistos, en progreso y lista de deseos.
                </p>
            </div>
        </div>

        <a
            href="{{ route('search') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:brightness-110"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
            <span>Añadir título</span>
        </a>
    </div>

    {{-- Pestañas de los 3 pilares --}}
    <div class="grid grid-cols-3 gap-1.5 rounded-2xl border border-white/[0.08] bg-slate-900/65 p-1.5 backdrop-blur-md sm:gap-2">
        @foreach ($pillars as $key => $meta)
            <button
                type="button"
                wire:click="setPillar('{{ $key }}')"
                @class([
                    'flex flex-col items-center justify-center gap-1 rounded-xl px-2 py-2.5 text-xs font-semibold transition sm:flex-row sm:gap-2 sm:px-4 sm:py-3 sm:text-sm',
                    $pillar === $key
                        ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-md ring-1 ring-sky-400/35'
                        : 'text-slate-400 hover:bg-white/[0.04] hover:text-slate-200',
                ])
            >
                <div class="flex items-center gap-1.5">
                    @if ($key === 'movie')
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18"/><path d="M3 7.5h4"/><path d="M3 12h18"/><path d="M3 16.5h4"/><path d="M17 3v18"/><path d="M17 7.5h4"/><path d="M17 16.5h4"/></svg>
                    @elseif ($key === 'tv')
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>
                    @else
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="6" x2="10" y1="12" y2="12"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="15" x2="15.01" y1="13" y2="13"/><line x1="18" x2="18.01" y1="11" y2="11"/><rect width="20" height="12" x="2" y="6" rx="2"/></svg>
                    @endif
                    <span class="truncate">{{ $meta['label'] }}</span>
                </div>
                <span @class([
                    'rounded-full px-2 py-0.5 text-[10px] font-bold sm:text-[11px]',
                    $pillar === $key ? 'bg-sky-400/25 text-sky-200' : 'bg-white/[0.07] text-slate-400',
                ])>
                    {{ $pillarCounts[$key] ?? 0 }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- Sub-filtros de estado + filtro rápido por título --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="setStatusFilter('all')"
                @class([
                    'rounded-full px-3.5 py-1.5 text-xs font-semibold ring-1 transition',
                    $statusFilter === 'all'
                        ? 'bg-white text-slate-950 ring-white shadow-sm'
                        : 'bg-slate-900/70 text-slate-300 ring-white/10 hover:bg-white/[0.08]',
                ])
            >
                Todos ({{ $statusCounts['all'] }})
            </button>

            @if ($currentPillarMeta['in_progress'] !== null)
                <button
                    type="button"
                    wire:click="setStatusFilter('in_progress')"
                    @class([
                        'rounded-full px-3.5 py-1.5 text-xs font-semibold ring-1 transition',
                        $statusFilter === 'in_progress'
                            ? 'bg-sky-500/25 text-sky-100 ring-sky-400/50 shadow-sm'
                            : 'bg-slate-900/70 text-slate-300 ring-white/10 hover:bg-white/[0.08]',
                    ])
                >
                    {{ $currentPillarMeta['in_progress'] }} ({{ $statusCounts['in_progress'] }})
                </button>
            @endif

            <button
                type="button"
                wire:click="setStatusFilter('completed')"
                @class([
                    'rounded-full px-3.5 py-1.5 text-xs font-semibold ring-1 transition',
                    $statusFilter === 'completed'
                        ? 'bg-violet-500/25 text-violet-100 ring-violet-400/50 shadow-sm'
                        : 'bg-slate-900/70 text-slate-300 ring-white/10 hover:bg-white/[0.08]',
                ])
            >
                {{ $currentPillarMeta['completed'] }} ({{ $statusCounts['completed'] }})
            </button>

            <button
                type="button"
                wire:click="setStatusFilter('planned')"
                @class([
                    'rounded-full px-3.5 py-1.5 text-xs font-semibold ring-1 transition',
                    $statusFilter === 'planned'
                        ? 'bg-amber-500/25 text-amber-100 ring-amber-400/50 shadow-sm'
                        : 'bg-slate-900/70 text-slate-300 ring-white/10 hover:bg-white/[0.08]',
                ])
            >
                Lista de deseos ({{ $statusCounts['planned'] }})
            </button>
        </div>

        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:w-auto">
            @if ($availableGenres !== [])
                <select
                    wire:model.live="genreFilter"
                    aria-label="Filtrar por género"
                    class="w-full rounded-xl border border-white/[0.08] bg-slate-900/75 px-3 py-2 text-xs text-slate-100 focus:border-sky-400/40 focus:outline-none sm:w-auto"
                >
                    <option value="">Todos los géneros</option>
                    @foreach ($availableGenres as $genre)
                        <option value="{{ $genre }}">{{ $genre }}</option>
                    @endforeach
                </select>
            @endif

            <select
                wire:model.live="sortBy"
                aria-label="Ordenar por"
                @class([
                    'w-full rounded-xl border border-white/[0.08] bg-slate-900/75 px-3 py-2 text-xs text-slate-100 focus:border-sky-400/40 focus:outline-none sm:w-auto',
                    'col-span-2 sm:col-span-1' => $availableGenres === [],
                ])
            >
                <option value="recent">Más recientes</option>
                <option value="rating">Mejor calificados</option>
                <option value="year_desc">Año de estreno</option>
                <option value="progress">Mayor progreso</option>
                <option value="title">Alfabético (A–Z)</option>
            </select>

            <div class="relative col-span-2 sm:col-span-1 sm:w-56">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input
                    type="search"
                    wire:model.live.debounce.250ms="filterQuery"
                    placeholder="Filtrar en {{ strtolower($currentPillarMeta['label']) }}…"
                    class="w-full rounded-xl border border-white/[0.08] bg-slate-900/75 py-2 pl-9 pr-3.5 text-xs text-slate-100 placeholder:text-slate-500 focus:border-sky-400/40 focus:outline-none"
                >
            </div>
        </div>
    </div>

    {{-- Rejilla de títulos --}}
    @if ($trackings->isEmpty())
        <div class="glass-panel flex flex-col items-center justify-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-800/80 text-slate-400 ring-1 ring-white/10">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-200">No hay títulos en esta vista</p>
            <p class="mt-1 text-xs text-slate-400">
                Usa el buscador para añadir {{ strtolower($currentPillarMeta['label']) }} a tu biblioteca o cambia de filtro.
            </p>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
            @foreach ($trackings as $tracking)
                @php
                    $item = $tracking->mediaItem;
                    $isTv = $item->type->isTv();
                    $isGame = $item->type->isGame();
                    $isMovie = $item->type->isMovie();

                    $badgeText = match ($tracking->status) {
                        \App\Enums\TrackingStatus::Planned => 'Deseado',
                        \App\Enums\TrackingStatus::InProgress => $isGame ? 'Jugando' : 'En progreso',
                        \App\Enums\TrackingStatus::UpToDate => 'Al día',
                        \App\Enums\TrackingStatus::Completed => $isGame ? 'Jugado' : 'Vista',
                        \App\Enums\TrackingStatus::Completed100 => '100% Platino',
                        default => $tracking->status->label(),
                    };

                    $metaParts = array_filter([
                        match (true) {
                            $isTv && $tracking->current_episode > 0 => sprintf('Último: S%02dE%02d', $tracking->current_season, $tracking->current_episode),
                            $isGame && $tracking->hoursPlayedValue() > 0 => number_format($tracking->hoursPlayedValue(), 1, ',', '.') . ' h jugadas',
                            $item->release_year !== null => (string) $item->release_year,
                            default => null,
                        },
                        $tracking->rating !== null ? '★ ' . $tracking->rating . '/10' : null,
                        $tracking->platform_used,
                    ]);
                    $meta = implode(' · ', $metaParts);
                @endphp

                <div wire:key="lib-{{ $tracking->id }}" class="h-full">
                    <x-poster-card
                        :media-id="$item->id"
                        :title="$item->title"
                        :poster="$item->effectivePosterPath($tracking->custom_poster_path)"
                        :color="$item->glowColor()"
                        :badge="$badgeText"
                        :badge-class="$tracking->status->color()"
                        :note="$tracking->hasContextNote() ? $tracking->context_note : null"
                        :meta="$meta"
                    >
                        <div class="mt-3 space-y-2">
                            {{-- Barra de progreso para series y juegos en curso --}}
                            @if ($isTv || ($isGame && $tracking->progressValue() > 0))
                                <div class="space-y-1">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-800/90">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-sky-400 via-cyan-400 to-emerald-400 transition-[width] duration-300"
                                            style="width: {{ $tracking->progressValue() }}%"
                                        ></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] font-medium text-slate-400">
                                        <span>{{ number_format($tracking->progressValue(), 0, ',', '.') }}%</span>
                                        @if ($isTv && $item->aired_episodes_count > 0)
                                            <span>{{ $item->aired_episodes_count }} eps</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            {{-- Acciones por pilar --}}
                            @if ($isMovie)
                                <div class="flex flex-col gap-1.5">
                                    @if (! $tracking->status->isFinished())
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'completed')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-gradient-to-r from-violet-500/20 to-fuchsia-500/20 px-2.5 py-2 text-xs font-semibold text-violet-100 ring-1 ring-violet-400/35 transition hover:from-violet-500/30 hover:to-fuchsia-500/30 disabled:opacity-50"
                                        >
                                            Marcar vista
                                        </button>
                                    @endif

                                    @if ($tracking->status !== \App\Enums\TrackingStatus::Planned)
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'planned')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-white/[0.06] px-2.5 py-1.5 text-xs font-medium text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                        >
                                            Lista de deseos
                                        </button>
                                    @endif
                                </div>
                            @elseif ($isGame)
                                <div class="flex flex-col gap-1.5">
                                    @if ($tracking->status !== \App\Enums\TrackingStatus::InProgress)
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'in_progress')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-gradient-to-r from-sky-500/20 to-indigo-500/20 px-2.5 py-2 text-xs font-semibold text-sky-100 ring-1 ring-sky-400/35 transition hover:from-sky-500/30 hover:to-indigo-500/30 disabled:opacity-50"
                                        >
                                            Jugando
                                        </button>
                                    @endif

                                    @if (! $tracking->status->isFinished())
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'completed')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-gradient-to-r from-violet-500/20 to-fuchsia-500/20 px-2.5 py-2 text-xs font-semibold text-violet-100 ring-1 ring-violet-400/35 transition hover:from-violet-500/30 hover:to-fuchsia-500/30 disabled:opacity-50"
                                        >
                                            Marcar jugado
                                        </button>
                                    @endif

                                    @if ($tracking->status !== \App\Enums\TrackingStatus::Planned)
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'planned')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-white/[0.06] px-2.5 py-1.5 text-xs font-medium text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                        >
                                            Lista de deseos
                                        </button>
                                    @endif
                                </div>
                            @elseif ($isTv)
                                <div class="flex flex-col gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openSeriesChecklist({{ $tracking->id }})"
                                        class="w-full rounded-xl bg-gradient-to-r from-sky-500/25 to-indigo-500/25 px-2.5 py-2 text-xs font-semibold text-sky-100 ring-1 ring-sky-400/40 transition hover:from-sky-500/35 hover:to-indigo-500/35"
                                    >
                                        Checklist episodios
                                    </button>

                                    <div class="grid grid-cols-2 gap-1.5">
                                        @if ($tracking->status->isContinueCandidate())
                                            <button
                                                type="button"
                                                wire:click="advanceEpisode({{ $tracking->id }})"
                                                wire:loading.attr="disabled"
                                                class="rounded-xl bg-emerald-500/15 px-2 py-1.5 text-[11px] font-semibold text-emerald-200 ring-1 ring-emerald-500/30 transition hover:bg-emerald-500/25 disabled:opacity-50"
                                            >
                                                +1 Ep
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="markStatus({{ $tracking->id }}, 'in_progress')"
                                                wire:loading.attr="disabled"
                                                class="rounded-xl bg-sky-500/10 px-2 py-1.5 text-[11px] font-semibold text-sky-200 ring-1 ring-sky-500/25 transition hover:bg-sky-500/20 disabled:opacity-50"
                                            >
                                                En progreso
                                            </button>
                                        @endif

                                        @if (! $tracking->status->isFinished())
                                            <button
                                                type="button"
                                                wire:click="markStatus({{ $tracking->id }}, 'completed')"
                                                wire:loading.attr="disabled"
                                                class="rounded-xl bg-violet-500/15 px-2 py-1.5 text-[11px] font-semibold text-violet-200 ring-1 ring-violet-500/30 transition hover:bg-violet-500/25 disabled:opacity-50"
                                            >
                                                Vista
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="markStatus({{ $tracking->id }}, 'planned')"
                                                wire:loading.attr="disabled"
                                                class="rounded-xl bg-white/[0.06] px-2 py-1.5 text-[11px] font-medium text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                            >
                                                Deseados
                                            </button>
                                        @endif
                                    </div>

                                    @if ($tracking->status !== \App\Enums\TrackingStatus::Planned && ! $tracking->status->isFinished())
                                        <button
                                            type="button"
                                            wire:click="markStatus({{ $tracking->id }}, 'planned')"
                                            wire:loading.attr="disabled"
                                            class="w-full rounded-xl bg-white/[0.06] px-2 py-1.5 text-[11px] font-medium text-slate-300 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                        >
                                            Lista de deseos
                                        </button>
                                    @endif
                                </div>
                            @endif

                            <button
                                type="button"
                                wire:click="removeFromLibrary({{ $tracking->id }})"
                                wire:confirm="¿Quitar {{ $item->title }} de tu biblioteca?"
                                class="w-full pt-0.5 text-center text-[11px] text-slate-500 transition hover:text-rose-300"
                            >
                                Quitar
                            </button>
                        </div>
                    </x-poster-card>
                </div>
            @endforeach
        </div>

        {{ $trackings->links('components.pagination') }}
    @endif
</section>
