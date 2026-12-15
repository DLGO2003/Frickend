@php
    /** @var \App\Models\MediaItem|null $series */
    /** @var \App\Models\UserMediaTracking|null $tracking */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Season> $seasons */
    /** @var array<int, array{total: int, aired: int, watched: int, watched_aired: int}> $seasonStats */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Episode> $expandedEpisodes */
    /** @var array<int, true> $watchedIds */
    /** @var bool $tmdbConfigured */
    /** @var bool $needsAutoSync */
@endphp

<div
    wire:key="series-checklist-root"
    x-data="{ loading: false }"
    x-on:open-series-checklist.window="loading = true"
    x-on:series-checklist-ready.window="loading = false"
    @@keydown.escape.window="if (loading || $wire.mediaItemId !== null) { loading = false; $wire.close(); }"
>
    {{-- Esqueleto de apertura instantánea (0 ms) --}}
    <div
        x-show="loading"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-2 backdrop-blur sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-busy="true"
        aria-label="Cargando checklist de episodios"
        x-on:click.self="loading = false; $wire.close()"
    >
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-slate-900 ring-1 ring-white/10 shadow-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-slate-800 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                    <div class="h-14 w-10 shrink-0 animate-pulse rounded-lg bg-slate-800"></div>
                    <div class="space-y-2 flex-1">
                        <div class="h-5 w-48 animate-pulse rounded bg-slate-800"></div>
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-sky-400 border-t-transparent"></span>
                            <span>Cargando temporadas y capítulos…</span>
                        </div>
                    </div>
                </div>
                <button
                    type="button"
                    x-on:click="loading = false; $wire.close()"
                    class="rounded-lg px-2.5 py-1 text-sm text-slate-400 ring-1 ring-white/10 transition hover:bg-slate-800 hover:text-slate-100"
                    aria-label="Cerrar checklist"
                >✕</button>
            </div>
            <div class="space-y-3 p-4 sm:p-6 animate-pulse">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-14 rounded-xl bg-slate-950/70 ring-1 ring-white/[0.06]"></div>
                @endfor
            </div>
        </div>
    </div>

    @if ($series !== null)
        <div
            x-show="!loading"
            wire:click.self="close"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-2 backdrop-blur sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Checklist de episodios de {{ $series->title }}"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-slate-900 ring-1 ring-white/10 shadow-2xl">
                {{-- Cabecera del modal --}}
                <div class="flex items-start justify-between gap-3 border-b border-slate-800 px-4 py-3.5 sm:px-6 sm:py-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        @if ($series->poster_path)
                            <img
                                src="{{ $series->effectivePosterPath($tracking?->custom_poster_path) }}"
                                alt="{{ $series->title }}"
                                class="h-14 w-10 shrink-0 rounded-lg object-cover ring-1 ring-white/10"
                            >
                        @endif

                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-semibold text-slate-100">{{ $series->title }}</h2>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                @if ($tracking !== null)
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 {{ $tracking->status->color() }}">
                                        {{ $tracking->status->label() }}
                                    </span>
                                    <span>{{ number_format($tracking->progressValue(), 0, ',', '.') }}% completado</span>
                                    @if ($tracking->current_episode > 0)
                                        <span>· Último visto: S{{ str_pad((string) $tracking->current_season, 2, '0', STR_PAD_LEFT) }}E{{ str_pad((string) $tracking->current_episode, 2, '0', STR_PAD_LEFT) }}</span>
                                    @endif
                                @else
                                    <span>Marca temporadas o capítulos para empezar el seguimiento.</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        @if ($tmdbConfigured && $seasons->isNotEmpty())
                            <button
                                type="button"
                                wire:click="syncEpisodes"
                                wire:loading.attr="disabled"
                                title="Comprobar si hay nuevas temporadas o episodios en TMDB"
                                aria-label="Actualizar episodios"
                                class="rounded-lg bg-sky-500/15 px-2 py-1.5 text-[11px] font-semibold text-sky-200 ring-1 ring-sky-400/30 transition hover:bg-sky-500/25 disabled:opacity-50 sm:px-2.5"
                            >
                                <span wire:loading.remove wire:target="syncEpisodes">↻ <span class="hidden sm:inline">Actualizar</span></span>
                                <span wire:loading wire:target="syncEpisodes">…</span>
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="close"
                            class="rounded-lg px-2.5 py-1 text-sm text-slate-400 ring-1 ring-white/10 transition hover:bg-slate-800 hover:text-slate-100"
                            aria-label="Cerrar checklist"
                        >✕</button>
                    </div>
                </div>

                {{-- Barra de progreso global --}}
                @if ($tracking !== null)
                    <div class="h-1.5 w-full bg-slate-800">
                        <div
                            class="h-full bg-gradient-to-r from-sky-400 to-emerald-400 transition-[width] duration-300"
                            style="width: {{ $tracking->progressValue() }}%"
                        ></div>
                    </div>
                @endif

                {{-- Cuerpo con temporadas y episodios --}}
                <div class="flex-1 overflow-y-auto px-4 py-4 space-y-3 sm:px-6">
                    @if ($seasons->isEmpty() && $needsAutoSync)
                        <div
                            wire:init="autoSyncIfNeeded"
                            class="rounded-xl border border-sky-400/20 bg-slate-950/60 px-5 py-10 text-center space-y-3"
                        >
                            <div class="mx-auto h-7 w-7 animate-spin rounded-full border-2 border-sky-400 border-t-transparent"></div>
                            <p class="text-sm font-semibold text-slate-100">Descargando temporadas y capítulos desde TMDB…</p>
                            <p class="text-xs text-slate-400">Solo se realiza la primera vez; después abrirá al instante.</p>
                        </div>
                    @elseif ($seasons->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-700 px-5 py-10 text-center space-y-3">
                            <p class="text-sm font-medium text-slate-300">Esta serie aún no tiene temporadas ni episodios cargados.</p>
                            <p class="text-xs text-slate-400">
                                @if ($tmdbConfigured)
                                    Puedes sincronizarlos ahora mismo desde TMDB para usar el checklist.
                                @else
                                    Configura <code class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px]">TMDB_API_KEY</code> en <code class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px]">.env</code> para descargar las temporadas.
                                @endif
                            </p>
                            @if ($tmdbConfigured)
                                <button
                                    type="button"
                                    wire:click="syncEpisodes"
                                    wire:loading.attr="disabled"
                                    class="rounded-lg bg-sky-500/20 px-4 py-2 text-xs font-semibold text-sky-200 ring-1 ring-sky-500/35 transition hover:bg-sky-500/30 disabled:opacity-50"
                                >
                                    <span wire:loading.remove wire:target="syncEpisodes">Sincronizar temporadas</span>
                                    <span wire:loading wire:target="syncEpisodes">Descargando…</span>
                                </button>
                            @endif
                        </div>
                    @else
                        @foreach ($seasons as $season)
                            @php
                                $stat = $seasonStats[$season->id] ?? ['total' => 0, 'aired' => 0, 'watched' => 0, 'watched_aired' => 0];
                                $totalEpisodesCount = $stat['total'];
                                $airedCount = $stat['aired'];
                                $watchedInSeason = $stat['watched'];
                                $watchedAiredInSeason = $stat['watched_aired'];
                                $allAiredWatched = $airedCount > 0 && $watchedAiredInSeason >= $airedCount;
                                $isExpanded = $expandedSeasonId === $season->id;
                                $seasonPercent = $airedCount > 0 ? round(($watchedAiredInSeason / $airedCount) * 100) : 0;
                            @endphp

                            <div
                                wire:key="season-{{ $season->id }}"
                                class="overflow-hidden rounded-xl bg-slate-950/60 ring-1 ring-white/10"
                            >
                                {{-- Cabecera de temporada --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                    <button
                                        type="button"
                                        wire:click="toggleExpand({{ $season->id }})"
                                        class="flex flex-1 items-center gap-3 text-left min-w-0"
                                    >
                                        <span class="text-xs text-slate-400 transition-transform {{ $isExpanded ? 'rotate-90' : '' }}">▶</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <span class="truncate text-sm font-semibold text-slate-100">
                                                    {{ $season->name ?: ($season->isSpecial() ? 'Especiales' : 'Temporada ' . $season->season_number) }}
                                                </span>
                                                @if ($season->isSpecial())
                                                    <span class="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] text-slate-400">No computa %</span>
                                                @endif
                                            </div>
                                            <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-400">
                                                <span>{{ $watchedInSeason }} / {{ $totalEpisodesCount }} vistos</span>
                                                @if ($airedCount > 0)
                                                    <div class="h-1 w-20 overflow-hidden rounded-full bg-slate-800">
                                                        <div class="h-full rounded-full bg-emerald-400 transition-[width] duration-300" style="width: {{ $seasonPercent }}%"></div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </button>

                                    @if ($airedCount > 0)
                                        <button
                                            type="button"
                                            wire:click="setSeasonWatched({{ $season->id }}, {{ $allAiredWatched ? 'false' : 'true' }})"
                                            wire:loading.attr="disabled"
                                            @class([
                                                'shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 transition disabled:opacity-50',
                                                $allAiredWatched
                                                    ? 'bg-emerald-500/20 text-emerald-200 ring-emerald-500/40 hover:bg-rose-500/15 hover:text-rose-200 hover:ring-rose-500/30'
                                                    : 'bg-slate-800 text-slate-200 ring-white/10 hover:bg-sky-500/20 hover:text-sky-200 hover:ring-sky-500/30',
                                            ])
                                        >
                                            {{ $allAiredWatched ? '✓ Temporada vista' : 'Marcar temporada vista' }}
                                        </button>
                                    @endif
                                </div>

                                {{-- Lista de episodios de la temporada --}}
                                @if ($isExpanded)
                                    <div class="border-t border-slate-800/80 divide-y divide-slate-800/60">
                                        @forelse ($expandedEpisodes as $episode)
                                            @php
                                                $isWatched = isset($watchedIds[$episode->id]);
                                                $isFuture = $episode->air_date !== null && $episode->air_date->gt(now());
                                            @endphp

                                            <button
                                                type="button"
                                                wire:key="ep-{{ $episode->id }}"
                                                wire:click="toggleEpisode({{ $episode->id }})"
                                                wire:loading.attr="disabled"
                                                @class([
                                                    'flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-slate-800/40 disabled:opacity-60',
                                                    $isWatched ? 'bg-emerald-500/5' : '',
                                                ])
                                            >
                                                <span @class([
                                                    'flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-xs font-bold ring-1 transition',
                                                    $isWatched
                                                        ? 'bg-emerald-500 text-slate-950 ring-emerald-400'
                                                        : 'bg-slate-900 text-transparent ring-slate-600',
                                                ])>
                                                    ✓
                                                </span>

                                                <span class="shrink-0 font-mono text-xs text-slate-400">
                                                    {{ $episode->code() }}
                                                </span>

                                                <div class="min-w-0 flex-1">
                                                    <p @class([
                                                        'truncate text-sm',
                                                        $isWatched ? 'text-slate-300 line-through decoration-slate-600' : 'text-slate-100',
                                                    ])>
                                                        {{ $episode->title ?? ('Episodio ' . $episode->episode_number) }}
                                                    </p>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[11px] text-slate-400">
                                                        @if ($episode->air_date !== null)
                                                            <time datetime="{{ $episode->air_date->toDateString() }}">{{ $episode->air_date->format('d/m/Y') }}</time>
                                                        @else
                                                            <span class="text-slate-500">Sin fecha</span>
                                                        @endif

                                                        @if ($episode->runtime_min !== null)
                                                            <span class="text-slate-500">· {{ $episode->runtime_min }} min</span>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if ($isFuture)
                                                    <span class="shrink-0 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-medium text-amber-300 ring-1 ring-amber-500/30">
                                                        Estreno<span class="hidden sm:inline"> {{ $episode->air_date->format('d/m/Y') }}</span>
                                                    </span>
                                                @endif
                                            </button>
                                        @empty
                                            <p class="px-4 py-3 text-xs text-slate-500">No hay episodios registrados en esta temporada.</p>
                                        @endforelse
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
