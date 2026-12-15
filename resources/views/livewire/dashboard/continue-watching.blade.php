@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\UserMediaTracking> $trackings */
    /** @var array<int, string> $nextEpisodes */
@endphp

<section
    class="space-y-5"
    wire:key="continue-section"
    x-data="{
        canLeft: false,
        canRight: false,
        updateArrows() {
            const el = this.$refs.rail;
            if (!el) return;
            this.canLeft = el.scrollLeft > 4;
            this.canRight = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
        },
        slide(dir) {
            const el = this.$refs.rail;
            if (!el) return;
            el.scrollBy({ left: dir * Math.max(260, el.clientWidth * 0.8), behavior: 'smooth' });
        },
        init() {
            this.$nextTick(() => this.updateArrows());
        }
    }"
    x-on:resize.window.debounce.150ms="updateArrows()"
>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
            </span>
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl font-bold tracking-tight text-white">Continuar viendo / jugando</h2>
                    <span class="rounded-full bg-white/[0.07] px-2.5 py-0.5 text-xs font-semibold text-slate-300 ring-1 ring-white/10">
                        {{ $trackings->count() }}
                    </span>
                </div>
                <p class="text-sm text-slate-400">
                    Acción rápida de 1 clic: <kbd class="rounded bg-slate-800/90 px-1.5 py-0.5 text-[11px] text-sky-200 ring-1 ring-white/10">+1 Ep</kbd>
                    en series o el control de progreso en juegos. Sin recargar.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            @if ($trackings->count() > 1)
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-on:click="slide(-1)"
                        :disabled="!canLeft"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-slate-900/75 text-sm text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.12] hover:text-white disabled:cursor-not-allowed disabled:opacity-35"
                        aria-label="Desplazar a la izquierda"
                    >←</button>
                    <button
                        type="button"
                        x-on:click="slide(1)"
                        :disabled="!canRight"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-slate-900/75 text-sm text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.12] hover:text-white disabled:cursor-not-allowed disabled:opacity-35"
                        aria-label="Desplazar a la derecha"
                    >→</button>
                </div>
            @endif

            <a
                href="{{ route('library', ['tipo' => 'tv', 'estado' => 'in_progress']) }}"
                class="text-xs font-semibold text-sky-300 transition hover:text-sky-200"
            >
                Ver todo en Biblioteca →
            </a>
        </div>
    </div>

    @if ($trackings->isEmpty())
        <div class="glass-panel flex flex-col items-center justify-center px-6 py-14 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-800/80 text-slate-400 ring-1 ring-white/10">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>
            </span>
            <p class="mt-3 text-sm font-medium text-slate-200">Nada en curso ahora mismo</p>
            <p class="mt-1 text-xs text-slate-400">
                Busca un título y márcalo como <span class="text-sky-300">En progreso</span> o
                <span class="text-emerald-300">Jugando</span> para verlo aquí.
            </p>
        </div>
    @else
        <div class="relative min-w-0 max-w-full">
            {{-- Flecha lateral flotante izquierda (escritorio) --}}
            <button
                type="button"
                x-show="canLeft"
                x-transition.opacity
                x-on:click="slide(-1)"
                class="absolute -left-3 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-slate-950/90 text-base text-white shadow-xl shadow-black/60 backdrop-blur transition hover:scale-105 hover:border-sky-400/50 hover:bg-slate-900 lg:flex"
                aria-label="Anterior"
            >←</button>

            {{-- Fila horizontal única con scroll suave --}}
            <div
                x-ref="rail"
                x-on:scroll.passive="updateArrows()"
                class="no-scrollbar flex w-full flex-nowrap gap-3.5 overflow-x-auto scroll-smooth snap-x snap-mandatory py-3 -my-3 sm:gap-4"
            >
                @foreach ($trackings as $tracking)
                    @php
                        $item = $tracking->mediaItem;
                        $isTv = $item->type->isTv();
                        $isGame = $item->type->isGame();
                        $episodeShare = $item->aired_episodes_count > 0 ? round(100 / $item->aired_episodes_count, 2) : 10;
                        $meta = match (true) {
                            $isTv => $nextEpisodes[$tracking->id] ?? '',
                            $isGame => number_format($tracking->hoursPlayedValue(), 1, ',', '.') . ' h jugadas',
                            default => $item->release_year !== null ? (string) $item->release_year : '',
                        };
                    @endphp

                    <div
                        wire:key="continue-{{ $tracking->id }}"
                        x-data="{ percent: {{ $tracking->progressValue() }} }"
                        class="w-[172px] shrink-0 snap-start sm:w-[204px] lg:w-[228px]"
                    >
                        <x-poster-card
                            :media-id="$item->id"
                            :title="$item->title"
                            :poster="$item->effectivePosterPath($tracking->custom_poster_path)"
                            :color="$item->glowColor()"
                            :badge="$tracking->status->label()"
                            :badge-class="$tracking->status->color()"
                            :note="$tracking->hasContextNote() ? $tracking->context_note : null"
                            :meta="$meta"
                        >
                            <div class="mt-3 space-y-2.5">
                                {{-- Barra de progreso (Optimistic UI: Alpine pinta al instante) --}}
                                <div class="space-y-1">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-800/90">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-sky-400 via-cyan-400 to-emerald-400 transition-[width] duration-500"
                                            :style="'width: ' + percent + '%'"
                                        ></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] font-medium text-slate-400">
                                        <span x-text="Math.round(percent) + '%'">{{ number_format($tracking->progressValue(), 0, ',', '.') }}%</span>
                                        @if ($isGame)
                                            <span>{{ number_format($tracking->hoursPlayedValue(), 1, ',', '.') }} h</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Acciones rápidas de 1 clic --}}
                                @if ($isTv)
                                    <div class="flex gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="advanceEpisode({{ $tracking->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="advanceEpisode({{ $tracking->id }})"
                                            x-on:click="percent = Math.min(100, percent + {{ $episodeShare }})"
                                            class="flex-1 rounded-xl bg-gradient-to-r from-sky-500/20 to-indigo-500/20 px-2.5 py-2 text-xs font-semibold text-sky-100 ring-1 ring-sky-400/35 transition hover:from-sky-500/30 hover:to-indigo-500/30 active:scale-[0.98] disabled:opacity-50"
                                        >
                                            <span wire:loading.remove wire:target="advanceEpisode({{ $tracking->id }})">+1 Ep</span>
                                            <span wire:loading wire:target="advanceEpisode({{ $tracking->id }})">Marcando…</span>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="openSeriesChecklist({{ $tracking->id }})"
                                            class="rounded-xl bg-white/[0.06] px-2.5 py-2 text-xs font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12]"
                                            title="Abrir checklist de temporadas y episodios"
                                        >
                                            Eps
                                        </button>
                                    </div>
                                @elseif ($isGame)
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="bumpGameProgress({{ $tracking->id }}, -10)"
                                            wire:loading.attr="disabled"
                                            x-on:click="percent = Math.max(0, percent - 10)"
                                            class="rounded-lg bg-white/[0.06] px-2 py-1 text-[11px] font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                        >-10%</button>

                                        <input
                                            type="range"
                                            min="0"
                                            max="100"
                                            step="5"
                                            value="{{ $tracking->progressValue() }}"
                                            x-model="percent"
                                            wire:change="setGameProgress({{ $tracking->id }}, $event.target.value)"
                                            class="h-1 w-full cursor-pointer accent-sky-400"
                                            aria-label="Progreso de {{ $item->title }}"
                                        >

                                        <button
                                            type="button"
                                            wire:click="bumpGameProgress({{ $tracking->id }}, 10)"
                                            wire:loading.attr="disabled"
                                            x-on:click="percent = Math.min(100, percent + 10)"
                                            class="rounded-lg bg-white/[0.06] px-2 py-1 text-[11px] font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                                        >+10%</button>
                                    </div>
                                @else
                                    <button
                                        type="button"
                                        wire:click="complete({{ $tracking->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="complete({{ $tracking->id }})"
                                        x-on:click="percent = 100"
                                        class="w-full rounded-xl bg-gradient-to-r from-violet-500/20 to-fuchsia-500/20 px-2.5 py-2 text-xs font-semibold text-violet-100 ring-1 ring-violet-400/35 transition hover:from-violet-500/30 hover:to-fuchsia-500/30 active:scale-[0.98] disabled:opacity-50"
                                    >
                                        <span wire:loading.remove wire:target="complete({{ $tracking->id }})">Marcar vista</span>
                                        <span wire:loading wire:target="complete({{ $tracking->id }})">Guardando…</span>
                                    </button>
                                @endif
                            </div>
                        </x-poster-card>
                    </div>
                @endforeach
            </div>

            {{-- Flecha lateral flotante derecha (escritorio) --}}
            <button
                type="button"
                x-show="canRight"
                x-transition.opacity
                x-on:click="slide(1)"
                class="absolute -right-3 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-slate-950/90 text-base text-white shadow-xl shadow-black/60 backdrop-blur transition hover:scale-105 hover:border-sky-400/50 hover:bg-slate-900 lg:flex"
                aria-label="Siguiente"
            >→</button>
        </div>
    @endif
</section>
