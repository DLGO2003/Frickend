@php
    /** @var bool $open */
    /** @var array<string, mixed>|null $detail */
    /** @var int|null $userRating */
    /** @var string $userPlatform */
    /** @var string $userNote */
    /** @var list<array{id: int, name: string, type_label: string, contains: bool}> $userLists */
@endphp

<div
    wire:key="media-detail-modal-root"
    x-data="{ loading: false, hint: null }"
    x-on:open-media-detail.window="loading = true; hint = $event.detail?.preview ?? $event.detail?.[0]?.preview ?? null"
    x-on:media-detail-ready.window="loading = false; hint = null"
    @@keydown.escape.window="if (loading || $wire.open) { loading = false; hint = null; $wire.close(); }"
>
    {{-- Esqueleto de apertura instantánea (0 ms) mientras Livewire hidrata la ficha --}}
    <div
        x-show="loading"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-2 backdrop-blur-md sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-busy="true"
        aria-label="Cargando detalles"
        x-on:click.self="loading = false; hint = null; $wire.close()"
    >
        <div class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-[#0b1121] shadow-2xl shadow-black/70">
            <div class="relative overflow-hidden border-b border-white/[0.08] px-6 pb-6 pt-6 sm:px-7">
                <button
                    type="button"
                    x-on:click="loading = false; hint = null; $wire.close()"
                    class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-slate-950/70 text-sm text-slate-300 backdrop-blur transition hover:bg-white/15 hover:text-white"
                    aria-label="Cerrar"
                >✕</button>

                <div class="relative flex flex-row items-center gap-4 sm:items-end sm:gap-5">
                    <template x-if="hint && hint.poster_url">
                        <img
                            :src="hint.poster_url"
                            :alt="hint.title || ''"
                            class="h-28 w-20 shrink-0 rounded-xl object-cover shadow-2xl ring-1 ring-white/20 sm:h-40 sm:w-28 sm:rounded-2xl"
                        >
                    </template>
                    <template x-if="!hint || !hint.poster_url">
                        <div class="h-28 w-20 shrink-0 animate-pulse rounded-xl bg-slate-800/90 sm:h-40 sm:w-28 sm:rounded-2xl"></div>
                    </template>

                    <div class="min-w-0 flex-1 space-y-3 pr-8">
                        <div class="flex gap-2">
                            <div class="h-5 w-16 animate-pulse rounded-full bg-slate-800/90"></div>
                            <div class="h-5 w-20 animate-pulse rounded-full bg-slate-800/70"></div>
                        </div>

                        <template x-if="hint && hint.title">
                            <h2 class="text-xl font-extrabold tracking-tight text-white sm:text-2xl" x-text="hint.title"></h2>
                        </template>
                        <template x-if="!hint || !hint.title">
                            <div class="h-7 w-3/4 animate-pulse rounded-lg bg-slate-800/90"></div>
                        </template>

                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-sky-400 border-t-transparent"></span>
                            <span>Cargando información y opciones…</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-5 px-6 py-5 sm:px-7 animate-pulse">
                <div class="space-y-2">
                    <div class="h-3 w-20 rounded bg-slate-800/90"></div>
                    <div class="flex flex-wrap gap-2">
                        <div class="h-6 w-20 rounded-full bg-slate-800/80"></div>
                        <div class="h-6 w-24 rounded-full bg-slate-800/80"></div>
                        <div class="h-6 w-16 rounded-full bg-slate-800/80"></div>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="h-3 w-24 rounded bg-slate-800/90"></div>
                    <div class="h-3.5 w-full rounded bg-slate-800/70"></div>
                    <div class="h-3.5 w-11/12 rounded bg-slate-800/70"></div>
                    <div class="h-3.5 w-4/5 rounded bg-slate-800/70"></div>
                </div>

                <div class="rounded-2xl border border-white/[0.06] bg-slate-900/50 p-4 space-y-3">
                    <div class="h-3 w-28 rounded bg-slate-800/90"></div>
                    <div class="flex gap-2">
                        <div class="h-8 w-24 rounded-xl bg-slate-800/80"></div>
                        <div class="h-8 w-20 rounded-xl bg-slate-800/80"></div>
                        <div class="h-8 w-28 rounded-xl bg-slate-800/80"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($open && $detail !== null)
        @php
            $backdrop = $detail['backdrop_url'] ?? $detail['poster_url'];
            $glow = $detail['glow_color'] ?? '#1e293b';
            $typeBadgeClass = match ($detail['type']) {
                'movie' => 'bg-violet-500/20 text-violet-200 ring-violet-400/40',
                'tv' => 'bg-sky-500/20 text-sky-200 ring-sky-400/40',
                default => 'bg-emerald-500/20 text-emerald-200 ring-emerald-400/40',
            };
            $currentStatus = $detail['tracking_status_value'] ?? null;
        @endphp

        <div
            x-show="!loading"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-2 backdrop-blur-md sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Detalles de {{ $detail['title'] }}"
            wire:click.self="close"
        >
            <div class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-[#0b1121] shadow-2xl shadow-black/70">
                {{-- Cabecera cinematográfica con backdrop --}}
                <div class="relative overflow-hidden border-b border-white/[0.08] px-6 pb-6 pt-6 sm:px-7">
                    @if ($backdrop)
                        <img
                            src="{{ $backdrop }}"
                            alt=""
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-30 blur-[2px] scale-105"
                        >
                    @endif
                    <div
                        class="pointer-events-none absolute inset-0 opacity-40"
                        style="background: radial-gradient(circle at 80% 15%, {{ $glow }}, transparent 65%);"
                    ></div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0b1121] via-[#0b1121]/75 to-[#0b1121]/40"></div>

                    <button
                        type="button"
                        wire:click="close"
                        class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-slate-950/70 text-sm text-slate-300 backdrop-blur transition hover:bg-white/15 hover:text-white"
                        aria-label="Cerrar detalles"
                    >✕</button>

                    <div class="relative flex flex-row items-center gap-4 sm:items-end sm:gap-5">
                        @if ($detail['poster_url'])
                            <img
                                src="{{ $detail['poster_url'] }}"
                                alt="{{ $detail['title'] }}"
                                class="h-28 w-20 shrink-0 rounded-xl object-cover shadow-2xl ring-1 ring-white/20 sm:h-40 sm:w-28 sm:rounded-2xl"
                            >
                        @endif

                        <div class="min-w-0 flex-1 space-y-2 pr-8 sm:space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $typeBadgeClass }}">
                                    {{ $detail['type_label'] }}
                                </span>

                                @if ($detail['tracking_status'])
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $detail['tracking_status_color'] }}">
                                        {{ $detail['tracking_status'] }}
                                    </span>
                                @endif

                                @if ($userRating !== null)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[11px] font-bold text-amber-200 ring-1 ring-amber-400/40">
                                        ★ Tu nota: {{ $userRating }}/10
                                    </span>
                                @elseif ($detail['rating'])
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-200 ring-1 ring-amber-400/30">
                                        ★ {{ $detail['rating'] }}
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                                {{ $detail['title'] }}
                            </h2>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-300">
                                @if ($detail['release_year'])
                                    <span>{{ $detail['release_year'] }}</span>
                                @endif
                                @if ($detail['runtime_min'])
                                    <span>· {{ $detail['runtime_min'] }} min{{ $detail['type'] === 'tv' ? '/ep' : '' }}</span>
                                @endif
                                @if ($detail['type'] === 'tv' && $detail['aired_episodes_count'] > 0)
                                    <span>· {{ $detail['aired_episodes_count'] }} episodios emitidos</span>
                                @endif
                                @if ($detail['series_status'])
                                    <span>· {{ $detail['series_status'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Cuerpo desplazable --}}
                <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5 sm:px-7">
                    {{-- Géneros --}}
                    <div class="space-y-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Géneros</h3>
                        @if ($detail['genres'] !== [])
                            <div class="flex flex-wrap gap-2">
                                @foreach ($detail['genres'] as $genre)
                                    <span class="rounded-full border border-sky-400/25 bg-sky-500/10 px-3 py-1 text-xs font-semibold text-sky-200">
                                        {{ $genre }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-500">Sin géneros registrados todavía.</p>
                        @endif
                    </div>

                    {{-- Descripción / Sinopsis --}}
                    <div class="space-y-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Descripción</h3>
                        @if ($detail['tagline'])
                            <p class="text-sm font-medium italic text-sky-200/90">“{{ $detail['tagline'] }}”</p>
                        @endif
                        @if ($detail['overview'])
                            <p class="text-sm leading-relaxed text-slate-200">
                                {{ $detail['overview'] }}
                            </p>
                        @else
                            <p class="rounded-xl border border-dashed border-white/10 bg-slate-900/50 px-4 py-3 text-xs text-slate-400">
                                No hay una descripción disponible para este título en este momento.
                            </p>
                        @endif
                    </div>

                    {{-- Panel interactivo de seguimiento personal --}}
                    <div class="space-y-4 rounded-2xl border border-white/[0.08] bg-slate-900/60 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-300">Tu seguimiento</h3>

                        @auth
                            {{-- Estado rápido según pilar --}}
                            <div class="flex flex-wrap gap-2">
                                @if ($detail['type'] === 'movie')
                                    <button
                                        type="button"
                                        wire:click="setStatus('completed')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            $currentStatus === 'completed'
                                                ? 'bg-violet-500/30 text-white ring-violet-400'
                                                : 'bg-violet-500/15 text-violet-200 ring-violet-400/30 hover:bg-violet-500/25',
                                        ])
                                    >Vista</button>
                                @elseif ($detail['type'] === 'game')
                                    <button
                                        type="button"
                                        wire:click="setStatus('in_progress')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            $currentStatus === 'in_progress'
                                                ? 'bg-sky-500/30 text-white ring-sky-400'
                                                : 'bg-sky-500/15 text-sky-200 ring-sky-400/30 hover:bg-sky-500/25',
                                        ])
                                    >Jugando</button>
                                    <button
                                        type="button"
                                        wire:click="setStatus('completed')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            in_array($currentStatus, ['completed', 'completed_100'], true)
                                                ? 'bg-violet-500/30 text-white ring-violet-400'
                                                : 'bg-violet-500/15 text-violet-200 ring-violet-400/30 hover:bg-violet-500/25',
                                        ])
                                    >Jugado</button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="setStatus('in_progress')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            in_array($currentStatus, ['in_progress', 'up_to_date'], true)
                                                ? 'bg-sky-500/30 text-white ring-sky-400'
                                                : 'bg-sky-500/15 text-sky-200 ring-sky-400/30 hover:bg-sky-500/25',
                                        ])
                                    >En progreso</button>
                                    <button
                                        type="button"
                                        wire:click="setStatus('completed')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            $currentStatus === 'completed'
                                                ? 'bg-violet-500/30 text-white ring-violet-400'
                                                : 'bg-violet-500/15 text-violet-200 ring-violet-400/30 hover:bg-violet-500/25',
                                        ])
                                    >Vista</button>
                                @endif

                                <button
                                    type="button"
                                    wire:click="setStatus('planned')"
                                    @class([
                                        'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                        $currentStatus === 'planned'
                                            ? 'bg-amber-500/30 text-white ring-amber-400'
                                            : 'bg-white/[0.06] text-slate-200 ring-white/10 hover:bg-white/[0.12]',
                                    ])
                                >Lista de deseos</button>

                                @if (in_array($currentStatus, ['in_progress', 'up_to_date', 'paused'], true))
                                    <button
                                        type="button"
                                        wire:click="setStatus('paused')"
                                        @class([
                                            'rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 transition',
                                            $currentStatus === 'paused'
                                                ? 'bg-orange-500/30 text-white ring-orange-400'
                                                : 'bg-white/[0.06] text-slate-300 ring-white/10 hover:bg-white/[0.12]',
                                        ])
                                    >En pausa</button>
                                @endif
                            </div>

                            {{-- Calificación personal 1-10 --}}
                            <div class="space-y-2 border-t border-white/[0.06] pt-3.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-medium text-slate-300">Tu calificación (1–10)</span>
                                    @if ($userRating !== null)
                                        <button
                                            type="button"
                                            wire:click="rate(null)"
                                            class="text-[11px] text-slate-400 transition hover:text-rose-300"
                                        >Quitar nota</button>
                                    @endif
                                </div>
                                <div class="grid grid-cols-5 gap-1.5 sm:grid-cols-10">
                                    @for ($score = 1; $score <= 10; $score++)
                                        <button
                                            type="button"
                                            wire:click="rate({{ $score }})"
                                            @class([
                                                'rounded-lg py-1.5 text-xs font-bold ring-1 transition',
                                                $userRating === $score
                                                    ? 'bg-amber-400 text-slate-950 ring-amber-300 shadow-sm'
                                                    : ($userRating !== null && $score < $userRating
                                                        ? 'bg-amber-500/20 text-amber-200 ring-amber-400/30 hover:bg-amber-500/30'
                                                        : 'bg-slate-950/70 text-slate-400 ring-white/10 hover:bg-white/10 hover:text-white'),
                                            ])
                                        >{{ $score }}</button>
                                    @endfor
                                </div>
                            </div>

                            {{-- Agregar a una lista (desplegable compacto con buscador para escalar a decenas de listas) --}}
                            @php
                                $assignedLists = array_values(array_filter(
                                    $userLists,
                                    static fn (array $list): bool => $list['contains'],
                                ));
                            @endphp
                            <div
                                class="space-y-2.5 border-t border-white/[0.06] pt-3.5"
                                x-data="{
                                    openLists: false,
                                    listSearch: '',
                                    matches(name) {
                                        const q = this.listSearch.trim().toLowerCase();
                                        return q === '' || name.toLowerCase().includes(q);
                                    }
                                }"
                                x-on:click.outside="openLists = false"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-300">Listas</span>
                                    <a
                                        href="{{ route('lists.index') }}"
                                        class="text-[11px] font-medium text-sky-300 transition hover:text-sky-200"
                                    >Gestionar listas →</a>
                                </div>

                                @if ($userLists !== [])
                                    <div class="relative">
                                        <button
                                            type="button"
                                            x-on:click="openLists = !openLists; if (openLists) $nextTick(() => $refs.listSearchInput?.focus())"
                                            class="flex w-full items-center justify-between gap-2 rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-left text-xs font-medium text-slate-200 transition hover:border-sky-400/40 hover:bg-slate-900"
                                        >
                                            <span class="truncate">
                                                @if (count($assignedLists) > 0)
                                                    En {{ count($assignedLists) }} {{ count($assignedLists) === 1 ? 'lista' : 'listas' }} · Agregar o quitar…
                                                @else
                                                    + Agregar a una lista…
                                                @endif
                                            </span>
                                            <svg
                                                class="h-4 w-4 shrink-0 text-slate-400 transition-transform"
                                                :class="openLists ? 'rotate-180' : ''"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            ><path d="m6 9 6 6 6-6"/></svg>
                                        </button>

                                        <div
                                            x-show="openLists"
                                            x-transition.opacity
                                            style="display: none;"
                                            class="mt-2 overflow-hidden rounded-xl border border-white/10 bg-[#080d1a] shadow-xl shadow-black/60"
                                        >
                                            <div class="border-b border-white/[0.06] p-2">
                                                <input
                                                    x-ref="listSearchInput"
                                                    type="text"
                                                    x-model="listSearch"
                                                    placeholder="Buscar lista…"
                                                    class="w-full rounded-lg border border-white/10 bg-slate-950/90 px-3 py-1.5 text-xs text-white placeholder:text-slate-500 focus:border-sky-400/50 focus:outline-none"
                                                >
                                            </div>

                                            <div class="max-h-44 divide-y divide-white/[0.04] overflow-y-auto p-1">
                                                @foreach ($userLists as $list)
                                                    <button
                                                        type="button"
                                                        wire:key="modal-list-{{ $list['id'] }}"
                                                        wire:click="toggleList({{ $list['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleList({{ $list['id'] }})"
                                                        x-show="matches(@js($list['name']))"
                                                        class="flex w-full items-center justify-between gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs transition hover:bg-white/[0.06] disabled:opacity-50"
                                                    >
                                                        <span class="flex min-w-0 items-center gap-2.5">
                                                            <span @class([
                                                                'flex h-4 w-4 shrink-0 items-center justify-center rounded text-[10px] font-bold ring-1 transition',
                                                                $list['contains']
                                                                    ? 'bg-emerald-500 text-slate-950 ring-emerald-400'
                                                                    : 'bg-slate-900 text-transparent ring-slate-600',
                                                            ])>✓</span>
                                                            <span class="truncate font-medium text-slate-100">{{ $list['name'] }}</span>
                                                        </span>
                                                        <span class="shrink-0 rounded-md bg-white/[0.05] px-1.5 py-0.5 text-[10px] text-slate-400">
                                                            {{ $list['type_label'] }}
                                                        </span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Chips compactos solo de las listas en las que SÍ está este título --}}
                                    @if ($assignedLists !== [])
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($assignedLists as $list)
                                                <button
                                                    type="button"
                                                    wire:key="modal-assigned-list-{{ $list['id'] }}"
                                                    wire:click="toggleList({{ $list['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/15 px-2.5 py-1 text-[11px] font-semibold text-emerald-200 ring-1 ring-emerald-400/35 transition hover:bg-rose-500/15 hover:text-rose-200 hover:ring-rose-400/35"
                                                    title="Quitar de {{ $list['name'] }}"
                                                >
                                                    <span class="max-w-[160px] truncate">{{ $list['name'] }}</span>
                                                    <span class="text-[10px] opacity-75">✕</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <p class="text-xs text-slate-400">
                                        Aún no tienes listas creadas.
                                        <a href="{{ route('lists.index') }}" class="font-semibold text-sky-300 hover:text-sky-200">Crea tu primera lista →</a>
                                    </p>
                                @endif
                            </div>

                            {{-- Nota de retorno (si está en curso, al día o en pausa) --}}
                            @if ($detail['can_have_note'])
                                <div class="space-y-2 border-t border-white/[0.06] pt-3.5">
                                    <label for="modal-note" class="text-xs font-medium text-slate-300">Nota de retorno</label>
                                    <div class="flex gap-2">
                                        <input
                                            id="modal-note"
                                            type="text"
                                            wire:model="userNote"
                                            maxlength="500"
                                            placeholder="Ej.: Minuto 42:15 o Jefe del cap 4…"
                                            class="flex-1 rounded-xl border border-white/10 bg-slate-950/80 px-3 py-2 text-xs text-white placeholder:text-slate-600 focus:border-amber-400/50 focus:outline-none"
                                        >
                                        <button
                                            type="button"
                                            wire:click="saveNote"
                                            class="rounded-xl bg-amber-500/20 px-3.5 py-2 text-xs font-semibold text-amber-200 ring-1 ring-amber-400/35 transition hover:bg-amber-500/30"
                                        >Guardar</button>
                                    </div>
                                    @error('userNote')
                                        <p class="text-[11px] text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-300">
                                <span>Inicia sesión para calificar, guardar en tu biblioteca o elegir plataforma.</span>
                                <a
                                    href="{{ route('login') }}"
                                    class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-3.5 py-2 font-semibold text-white"
                                >Iniciar sesión</a>
                            </div>
                        @endauth
                    </div>

                    {{-- Plataformas / Streaming / Desarrolladores --}}
                    @if ($detail['providers'] !== [] || $detail['platforms'] !== [] || $detail['developers'] !== [])
                        <div class="grid gap-4 border-t border-white/[0.07] pt-4 sm:grid-cols-2">
                            @if ($detail['providers'] !== [])
                                <div class="space-y-1.5">
                                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Disponible en</h4>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($detail['providers'] as $provider)
                                            <span class="rounded-lg bg-white/[0.06] px-2.5 py-1 text-xs font-medium text-slate-200 ring-1 ring-white/10">
                                                {{ $provider }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($detail['platforms'] !== [])
                                <div class="space-y-1.5">
                                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Plataformas</h4>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($detail['platforms'] as $platform)
                                            <span class="rounded-lg bg-white/[0.06] px-2.5 py-1 text-xs font-medium text-slate-200 ring-1 ring-white/10">
                                                {{ $platform }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($detail['developers'] !== [])
                                <div class="space-y-1.5">
                                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Desarrollador</h4>
                                    <p class="text-xs font-medium text-slate-200">{{ implode(', ', $detail['developers']) }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Pie del modal --}}
                <div class="flex items-center justify-end gap-2 border-t border-white/[0.07] bg-slate-950/60 px-6 py-3.5">
                    @if ($detail['type'] === 'tv' && auth()->check())
                        <button
                            type="button"
                            wire:click="openChecklist"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-sky-500/20 px-4 py-2 text-xs font-semibold text-sky-200 ring-1 ring-sky-400/35 transition hover:bg-sky-500/30 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="openChecklist">Ver checklist de episodios</span>
                            <span wire:loading wire:target="openChecklist">Cargando capítulos…</span>
                        </button>
                    @endif

                    <button
                        type="button"
                        wire:click="close"
                        class="rounded-xl bg-white/[0.07] px-4 py-2 text-xs font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.14]"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
