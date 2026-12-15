@php
    /** @var list<array<string, mixed>> $results */
    /** @var \Illuminate\Pagination\LengthAwarePaginator<array<string, mixed>> $paginatedResults */
    /** @var list<string> $pickerUrls */
@endphp

<section class="space-y-6" wire:key="search-section" @@keydown.escape.window="$wire.closePicker()">
    {{-- Cabecera + Buscador hero --}}
    <div class="glass-panel space-y-5 p-6">
        <div class="flex items-center gap-3.5">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500/20 to-indigo-500/20 text-sky-300 ring-1 ring-white/15">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-white">Buscar</h1>
                <p class="mt-0.5 text-sm text-slate-400">
                    Consulta unificada en paralelo sobre TMDB (películas y series) e IGDB (videojuegos).
                    Nada se guarda hasta que tú lo decidas.
                </p>
            </div>
        </div>

        <form wire:submit.prevent="search" class="flex gap-2">
            <div class="relative min-w-0 flex-1">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 sm:left-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input
                    type="search"
                    wire:model.live.debounce.500ms="query"
                    placeholder="Dune, Elden Ring, Resident Evil…"
                    autocomplete="off"
                    class="w-full rounded-2xl border border-white/10 bg-slate-950/80 py-3 pl-10 pr-3 text-sm text-white shadow-inner placeholder:text-slate-500 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20 sm:py-4 sm:pl-12 sm:pr-24 sm:text-base"
                >
                <span
                    wire:loading
                    wire:target="query,search,setTypeFilter"
                    class="absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-full bg-sky-500/15 px-2.5 py-1 text-[11px] font-medium text-sky-300 ring-1 ring-sky-500/30 sm:inline-block"
                >Buscando…</span>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="shrink-0 rounded-2xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-3 text-xs font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:brightness-110 disabled:opacity-50 sm:px-5 sm:py-3.5 sm:text-sm"
            >
                <span wire:loading.remove wire:target="query,search,setTypeFilter">Buscar</span>
                <span wire:loading wire:target="query,search,setTypeFilter">…</span>
            </button>
        </form>

        {{-- Filtro rápido por tipo de medio --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
                'all' => 'Todos',
                'movie' => 'Películas',
                'tv' => 'Series',
                'game' => 'Videojuegos',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setTypeFilter('{{ $key }}')"
                    @class([
                        'rounded-full px-3.5 py-1.5 text-xs font-semibold ring-1 transition',
                        $typeFilter === $key
                            ? 'bg-sky-500/25 text-white ring-sky-400/50 shadow-sm'
                            : 'bg-slate-950/60 text-slate-300 ring-white/10 hover:bg-white/[0.08] hover:text-white',
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    @if (mb_strlen(trim($query)) < 2)
        <div class="glass-panel flex flex-col items-center justify-center px-6 py-14 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-800/80 text-slate-400 ring-1 ring-white/10">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </span>
            <p class="mt-3 text-sm font-medium text-slate-300">Escribe al menos 2 caracteres para buscar en el catálogo mundial.</p>
        </div>
    @elseif ($results === [] && ! $searching)
        <div class="glass-panel px-6 py-12 text-center text-sm text-slate-400">
            Sin resultados. Si trabajas en local, configura
            <span class="text-sky-300">TMDB_READ_TOKEN / TMDB_API_KEY</span> y
            <span class="text-sky-300">IGDB_CLIENT_ID / IGDB_CLIENT_SECRET</span>
            en <code class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px]">.env</code> para consultar los catálogos reales.
        </div>
    @else
        <div class="flex items-center justify-between text-xs text-slate-400">
            <span>
                <span class="font-semibold text-slate-200">{{ $paginatedResults->total() }}</span> resultados encontrados
            </span>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
            @foreach ($paginatedResults as $result)
                @php
                    $badgeClass = match ($result['type']) {
                        'movie' => 'bg-violet-500/20 text-violet-200 ring-violet-400/40',
                        'tv' => 'bg-sky-500/20 text-sky-200 ring-sky-400/40',
                        default => 'bg-emerald-500/20 text-emerald-200 ring-emerald-400/40',
                    };
                @endphp

                <div wire:key="result-{{ $result['type'] }}-{{ $result['external_id'] }}" class="h-full">
                    <x-poster-card
                        :preview="$result"
                        :title="$result['title']"
                        :poster="$result['poster_url'] ?? null"
                        :badge="\App\Enums\MediaType::from($result['type'])->label()"
                        :badge-class="$badgeClass"
                        :meta="trim(($result['release_year'] ?? '—') . ' · ' . $result['source'], ' ·')"
                    >
                        <div class="mt-3 space-y-1.5">
                            @if ($result['type'] === 'movie')
                                <button
                                    type="button"
                                    wire:click="markCompleted(@js($result))"
                                    wire:loading.attr="disabled"
                                    class="w-full rounded-xl bg-gradient-to-r from-violet-500/20 to-fuchsia-500/20 px-2.5 py-2 text-xs font-semibold text-violet-100 ring-1 ring-violet-400/35 transition hover:from-violet-500/30 hover:to-fuchsia-500/30 disabled:opacity-50"
                                >
                                    Marcar vista
                                </button>
                            @elseif ($result['type'] === 'game')
                                <button
                                    type="button"
                                    wire:click="trackNow(@js($result))"
                                    wire:loading.attr="disabled"
                                    class="w-full rounded-xl bg-gradient-to-r from-emerald-500/20 to-teal-500/20 px-2.5 py-2 text-xs font-semibold text-emerald-100 ring-1 ring-emerald-400/35 transition hover:from-emerald-500/30 hover:to-teal-500/30 disabled:opacity-50"
                                >
                                    Jugando
                                </button>

                                <button
                                    type="button"
                                    wire:click="markCompleted(@js($result))"
                                    wire:loading.attr="disabled"
                                    class="w-full rounded-xl bg-gradient-to-r from-violet-500/20 to-fuchsia-500/20 px-2.5 py-1.5 text-xs font-semibold text-violet-100 ring-1 ring-violet-400/35 transition hover:from-violet-500/30 hover:to-fuchsia-500/30 disabled:opacity-50"
                                >
                                    Marcar jugado
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="openSeriesChecklist(@js($result))"
                                    wire:loading.attr="disabled"
                                    class="w-full rounded-xl bg-gradient-to-r from-sky-500/25 to-indigo-500/25 px-2.5 py-2 text-xs font-semibold text-sky-100 ring-1 ring-sky-400/40 transition hover:from-sky-500/35 hover:to-indigo-500/35 disabled:opacity-50"
                                >
                                    Checklist episodios
                                </button>

                                <div class="grid grid-cols-2 gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="trackNow(@js($result))"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-emerald-500/15 px-2 py-1.5 text-[11px] font-semibold text-emerald-200 ring-1 ring-emerald-500/30 transition hover:bg-emerald-500/25 disabled:opacity-50"
                                    >
                                        En progreso
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="markCompleted(@js($result))"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-violet-500/15 px-2 py-1.5 text-[11px] font-semibold text-violet-200 ring-1 ring-violet-400/35 transition hover:bg-violet-500/25 disabled:opacity-50"
                                    >
                                        Vista
                                    </button>
                                </div>
                            @endif

                            <button
                                type="button"
                                wire:click="saveResult(@js($result))"
                                wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-white/[0.06] px-2.5 py-1.5 text-xs font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.12] disabled:opacity-50"
                            >
                                Lista de deseos
                            </button>

                            <button
                                type="button"
                                wire:click="openPosterPicker(@js($result))"
                                class="w-full rounded-xl px-2.5 py-1.5 text-xs font-medium text-sky-300 ring-1 ring-sky-500/20 transition hover:bg-sky-500/10"
                            >
                                Elegir portada
                            </button>
                        </div>
                    </x-poster-card>
                </div>
            @endforeach
        </div>

        {{ $paginatedResults->links('components.pagination') }}
    @endif

    {{-- Modal: selector de portadas alternativas --}}
    @if ($pickerResult !== null)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-md"
            role="dialog"
            aria-modal="true"
            aria-label="Selector de portadas"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-white/10 bg-slate-900/95 p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-white">Portadas de {{ $pickerResult['title'] }}</h2>
                        <p class="text-xs text-slate-400">Elige una carátula alternativa: se guardará como tu portada personal.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closePicker"
                        class="rounded-xl px-2.5 py-1 text-sm text-slate-400 ring-1 ring-white/10 transition hover:bg-white/10 hover:text-white"
                    >✕</button>
                </div>

                @if ($pickerUrls === [])
                    <p class="mt-4 rounded-xl bg-slate-950/60 px-4 py-3 text-sm text-slate-400">
                        Este título no expone portadas alternativas (IGDB no publica carátulas múltiples).
                        Pega una URL personalizada abajo.
                    </p>
                @else
                    <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4">
                        @foreach ($pickerUrls as $url)
                            <button
                                type="button"
                                wire:click="choosePoster(@js($url))"
                                class="group relative aspect-[2/3] overflow-hidden rounded-xl ring-1 ring-white/10 transition hover:scale-[1.02] hover:ring-sky-400"
                            >
                                <img src="{{ $url }}" alt="Portada alternativa" loading="lazy" class="h-full w-full object-cover">
                                <span class="absolute inset-x-0 bottom-0 bg-slate-950/85 py-1.5 text-[11px] font-semibold text-sky-200 opacity-0 transition group-hover:opacity-100">
                                    Usar esta
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 space-y-2 border-t border-white/10 pt-4">
                    <label for="custom-poster-url" class="text-xs font-medium text-slate-300">URL de portada personalizada</label>
                    <div class="flex gap-2">
                        <input
                            id="custom-poster-url"
                            type="url"
                            wire:model="customUrl"
                            placeholder="https://…/caratula.jpg"
                            class="flex-1 rounded-xl bg-slate-950/80 px-3 py-2 text-sm text-slate-100 ring-1 ring-white/10 placeholder:text-slate-600 focus:outline-none focus:ring-sky-400/50"
                        >
                        <button
                            type="button"
                            wire:click="saveCustomUrl"
                            class="rounded-xl bg-sky-500/20 px-4 py-2 text-sm font-semibold text-sky-200 ring-1 ring-sky-500/35 transition hover:bg-sky-500/30"
                        >
                            Guardar
                        </button>
                    </div>

                    @error('customUrl')
                        <p class="text-xs text-rose-400">{{ $message }}</p>
                    @enderror

                    <button
                        type="button"
                        wire:click="chooseOriginal"
                        class="text-xs text-slate-400 underline decoration-slate-700 underline-offset-2 transition hover:text-slate-200"
                    >
                        Restaurar la portada original del proveedor
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>
