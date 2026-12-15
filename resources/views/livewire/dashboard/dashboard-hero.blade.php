@php
    /** @var \App\Models\User $user */
    /** @var \App\Data\LifetimeStats $stats */
    /** @var string $totalTimeLabel */
    /** @var list<array<string, mixed>> $slides */
@endphp

<section class="space-y-5" wire:key="dashboard-hero">
    {{-- Carrusel cinematográfico de toda la biblioteca --}}
    @if ($slides !== [])
        <div
            x-data="{
                slides: @js($slides),
                index: 0,
                paused: false,
                timer: null,
                get current() {
                    return this.slides[this.index] ?? this.slides[0];
                },
                next() {
                    this.index = (this.index + 1) % this.slides.length;
                },
                prev() {
                    this.index = (this.index - 1 + this.slides.length) % this.slides.length;
                },
                go(i) {
                    this.index = i;
                },
                init() {
                    if (this.slides.length > 1) {
                        this.timer = setInterval(() => {
                            if (!this.paused) this.next();
                        }, 6000);
                    }
                },
                destroy() {
                    if (this.timer) clearInterval(this.timer);
                }
            }"
            x-on:mouseenter="paused = true"
            x-on:mouseleave="paused = false"
            class="group/carousel relative overflow-hidden rounded-3xl border border-white/[0.09] bg-slate-900/70 shadow-2xl shadow-black/40 transition-all duration-300 ease-out hover:-translate-y-1 hover:scale-[1.01] hover:border-sky-400/40 hover:shadow-sky-500/20 hover:ring-1 hover:ring-sky-400/30"
        >
            {{-- Backdrop dinámico --}}
            <template x-if="current.backdrop">
                <img
                    :src="current.backdrop"
                    :alt="current.title"
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-30 blur-[2px] scale-105 transition-transform duration-700 ease-out group-hover/carousel:scale-110"
                >
            </template>

            {{-- Degradados cinematográficos --}}
            <div
                class="pointer-events-none absolute inset-0 opacity-35 transition-opacity duration-500 group-hover/carousel:opacity-50"
                :style="'background: radial-gradient(circle at 85% 20%, ' + current.glow + ', transparent 60%);'"
            ></div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#050814]/95 via-[#050814]/80 to-[#050814]/45"></div>

            <div class="relative flex h-[370px] flex-col justify-between gap-5 overflow-hidden p-5 sm:h-[305px] sm:p-8 lg:h-[275px] lg:flex-row lg:items-center">
                <div class="flex min-w-0 max-w-2xl flex-1 flex-col justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.05] px-3 py-1 text-xs font-medium text-sky-300 backdrop-blur">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            <span>Hola, {{ explode(' ', $user->name)[0] }} · Tu biblioteca</span>
                        </div>

                        <span
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 backdrop-blur"
                            :class="current.status_color"
                            x-text="current.status_label"
                        ></span>

                        <template x-if="current.rating !== null">
                            <span class="rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[11px] font-bold text-amber-200 ring-1 ring-amber-400/40" x-text="'★ ' + current.rating + '/10'"></span>
                        </template>
                    </div>

                    <div class="space-y-2">
                        <div class="flex h-5 flex-wrap items-center gap-2 overflow-hidden text-xs text-slate-300">
                            <span class="rounded-md bg-white/10 px-2 py-0.5 font-semibold text-white" x-text="current.type_label"></span>
                            <template x-if="current.release_year">
                                <span x-text="current.release_year"></span>
                            </template>
                            <template x-for="genre in current.genres" :key="genre">
                                <span class="text-slate-400" x-text="'· ' + genre"></span>
                            </template>
                        </div>

                        <h1
                            x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: current.media_item_id })"
                            class="cursor-pointer truncate text-2xl font-extrabold tracking-tight text-white transition hover:text-sky-200 sm:text-3xl lg:text-4xl"
                            :title="current.title"
                            x-text="current.title"
                        ></h1>

                        <p
                            class="h-10 line-clamp-2 max-w-xl text-sm leading-relaxed text-slate-300/90"
                            x-text="current.overview || 'Haz clic en Ver detalles para consultar la descripción completa y los géneros de este título.'"
                        ></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button
                            type="button"
                            x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: current.media_item_id })"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-3.5 py-2 text-xs font-semibold text-white shadow-lg shadow-sky-500/25 transition hover:brightness-110 active:scale-[0.98] sm:px-4 sm:py-2.5 sm:text-sm"
                        >
                            <span>Ver detalles</span>
                        </button>

                        <template x-if="current.is_tv">
                            <button
                                type="button"
                                x-on:click="Livewire.dispatch('open-series-checklist', { mediaItemId: current.media_item_id })"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-sky-400/35 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-100 backdrop-blur transition hover:bg-sky-500/25 sm:gap-2 sm:px-4 sm:py-2.5 sm:text-sm"
                            >
                                <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                <span>Checklist</span>
                            </button>
                        </template>

                        <a
                            href="{{ route('library') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.07] px-3 py-2 text-xs font-semibold text-white backdrop-blur transition hover:bg-white/[0.12] sm:px-4 sm:py-2.5 sm:text-sm"
                        >
                            <span>Biblioteca</span>
                        </a>

                        <a
                            href="{{ route('search') }}"
                            class="hidden items-center gap-2 rounded-xl border border-white/10 bg-slate-950/60 px-4 py-2.5 text-sm font-medium text-slate-200 backdrop-blur transition hover:border-sky-400/40 hover:text-white sm:inline-flex"
                        >
                            <span>+ Añadir título</span>
                        </a>
                    </div>
                </div>

                {{-- Póster flotante de tamaño fijo (escritorio) --}}
                <div class="hidden h-48 w-32 shrink-0 lg:block">
                    <template x-if="current.poster">
                        <div
                            x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: current.media_item_id })"
                            class="relative h-full w-full cursor-pointer"
                        >
                            <div
                                class="pointer-events-none absolute -inset-3 rounded-3xl opacity-50 blur-2xl transition-all duration-500 group-hover/carousel:opacity-85"
                                :style="'background-color: ' + current.glow"
                            ></div>
                            <img
                                :src="current.poster"
                                :alt="current.title"
                                class="relative h-48 w-32 rounded-2xl object-cover shadow-2xl ring-1 ring-white/20 transition-transform duration-300 ease-out group-hover/carousel:scale-[1.04]"
                            >
                        </div>
                    </template>
                </div>
            </div>

            {{-- Barra de controles del carrusel --}}
            <template x-if="slides.length > 1">
                <div class="relative flex flex-wrap items-center justify-between gap-3 border-t border-white/[0.07] bg-slate-950/45 px-6 py-3 backdrop-blur sm:px-8">
                    {{-- Indicadores de slides --}}
                    <div class="flex items-center gap-2 overflow-x-auto">
                        <span class="shrink-0 rounded-full bg-white/[0.07] px-2.5 py-0.5 text-[11px] font-semibold text-slate-300 ring-1 ring-white/10" x-text="(index + 1) + ' / ' + slides.length"></span>

                        <div class="hidden items-center gap-1.5 sm:flex">
                            <template x-for="(slide, i) in slides.slice(0, 14)" :key="slide.media_item_id">
                                <button
                                    type="button"
                                    x-on:click="go(i)"
                                    :aria-label="'Ir a ' + slide.title"
                                    :title="slide.title"
                                    class="h-1.5 rounded-full transition-all duration-300"
                                    :class="index === i ? 'w-6 bg-sky-400' : 'w-1.5 bg-white/20 hover:bg-white/45'"
                                ></button>
                            </template>
                            <template x-if="slides.length > 14">
                                <span class="text-[11px] text-slate-500" x-text="'+' + (slides.length - 14)"></span>
                            </template>
                        </div>
                    </div>

                    {{-- Botones Anterior / Siguiente --}}
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-on:click="prev()"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-white/[0.06] text-sm text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.14] hover:text-white"
                            aria-label="Título anterior"
                        >←</button>
                        <button
                            type="button"
                            x-on:click="next()"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-white/[0.06] text-sm text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.14] hover:text-white"
                            aria-label="Título siguiente"
                        >→</button>
                    </div>
                </div>
            </template>
        </div>
    @else
        {{-- Estado vacío si aún no hay nada en la biblioteca --}}
        <div class="glass-panel relative overflow-hidden p-6 sm:p-8">
            <div class="space-y-3">
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    Películas, series y videojuegos en un solo lugar
                </h1>
                <p class="text-sm text-slate-300">
                    Busca títulos, lleva tu lista de deseos y marca tu progreso por temporada y capítulo.
                </p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('search') }}" class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/25">
                        Explorar catálogo
                    </a>
                    <a href="{{ route('library') }}" class="rounded-xl border border-white/15 bg-white/[0.07] px-4 py-2.5 text-sm font-semibold text-white">
                        Ir a Biblioteca
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Strip de 4 estadísticas en tiempo real --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="glass-card min-w-0 p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Tiempo invertido</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/25">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-white">{{ $totalTimeLabel }}</p>
            <p class="mt-1 text-[11px] text-slate-400">
                Cine {{ $stats->hoursOf(\App\Enums\MediaType::Movie) }}h · Series {{ $stats->hoursOf(\App\Enums\MediaType::Tv) }}h · Juegos {{ $stats->hoursOf(\App\Enums\MediaType::Game) }}h
            </p>
        </div>

        <a href="{{ route('library', ['tipo' => 'tv', 'estado' => 'in_progress']) }}" class="glass-card min-w-0 p-4 hover:border-sky-400/30">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">En curso / Al día</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/25">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-white">{{ $stats->inProgressCount + $stats->upToDateCount }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Títulos activos ahora mismo</p>
        </a>

        <a href="{{ route('library', ['tipo' => 'movie', 'estado' => 'completed']) }}" class="glass-card min-w-0 p-4 hover:border-violet-400/30">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Completados</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-500/15 text-violet-300 ring-1 ring-violet-500/25">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-white">{{ $stats->completedCount }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Vistos y jugados en total</p>
        </a>

        <a href="{{ route('library', ['tipo' => 'movie', 'estado' => 'planned']) }}" class="glass-card min-w-0 p-4 hover:border-amber-400/30">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Lista de deseos</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/25">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-white">{{ $stats->plannedCount }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Pendientes por disfrutar</p>
        </a>
    </div>
</section>
