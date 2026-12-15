<section
    class="mx-auto max-w-2xl space-y-6"
    x-data
    @@keydown.window="
        if (['INPUT', 'TEXTAREA'].includes($event.target.tagName)) return;
        if ($event.key === 'ArrowRight') { $event.preventDefault(); $wire.decide('complete'); }
        else if ($event.key === 'ArrowUp') { $event.preventDefault(); $wire.decide('plan'); }
        else if ($event.key === 'ArrowLeft') { $event.preventDefault(); $wire.decide('dismiss'); }
    "
    wire:key="burst-section"
>
    <div class="glass-panel p-6 text-center">
        <span class="mx-auto inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-500/20 to-sky-500/20 text-sky-300 ring-1 ring-white/15">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white">Modo Ráfaga</h1>
        <p class="mt-1 text-sm text-slate-400">
            Calibra títulos populares en un segundo, sin salir del teclado:
            <kbd class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px] text-slate-200 ring-1 ring-white/10">←</kbd> descartar ·
            <kbd class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px] text-slate-200 ring-1 ring-white/10">↑</kbd> guardar ·
            <kbd class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px] text-slate-200 ring-1 ring-white/10">→</kbd> completado
        </p>
    </div>

    <div class="flex items-center justify-between text-xs text-slate-400">
        <span class="rounded-full bg-white/[0.05] px-3 py-1 font-medium text-slate-300 ring-1 ring-white/10">
            @if ($total > 0 && $current !== null)
                Quedan {{ $remaining }} de {{ $total }}
            @else
                Mazo vacío
            @endif
        </span>
        <button
            type="button"
            wire:click="loadCandidates(true)"
            wire:loading.attr="disabled"
            class="rounded-xl px-3.5 py-1.5 font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.08] disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="loadCandidates">Recargar mazo</span>
            <span wire:loading wire:target="loadCandidates">Cargando…</span>
        </button>
    </div>

    @if ($current === null)
        <div class="glass-panel px-6 py-16 text-center">
            <p class="text-lg font-bold text-white">¡Ráfaga completada!</p>
            <p class="mt-1 text-sm text-slate-400">No quedan títulos populares por calibrar.</p>
            <button
                type="button"
                wire:click="loadCandidates(true)"
                wire:loading.attr="disabled"
                class="mt-4 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:brightness-110 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="loadCandidates">Cargar más títulos</span>
                <span wire:loading wire:target="loadCandidates">Cargando…</span>
            </button>
        </div>
    @else
        <div
            class="mx-auto w-full max-w-xs"
            wire:key="burst-{{ $current['type'] }}-{{ $current['external_id'] }}"
            x-data
            x-transition.opacity
        >
            <x-poster-card
                :preview="$current"
                :title="$current['title']"
                :poster="$current['poster_url'] ?? null"
                color="#38bdf8"
                :meta="($current['release_year'] ?? '—') . ' · ' . $current['source']"
            >
                <p class="mt-2 h-[3.75rem] line-clamp-3 text-xs leading-relaxed text-slate-400">
                    {{ filled($current['overview'] ?? null) ? $current['overview'] : 'Haz clic en la portada para ver más detalles de este título.' }}
                </p>
            </x-poster-card>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <button
                type="button"
                wire:click="decide('dismiss')"
                wire:loading.attr="disabled"
                class="rounded-2xl bg-rose-500/15 px-2 py-3 text-xs font-semibold text-rose-200 ring-1 ring-rose-500/35 transition hover:bg-rose-500/25 active:scale-[0.98] disabled:opacity-50 sm:px-3 sm:py-3.5 sm:text-sm"
            >
                Descartar <kbd class="ml-1 hidden rounded bg-slate-950/60 px-1.5 py-0.5 text-[11px] sm:inline">←</kbd>
            </button>

            <button
                type="button"
                wire:click="decide('plan')"
                wire:loading.attr="disabled"
                class="rounded-2xl bg-sky-500/15 px-2 py-3 text-xs font-semibold text-sky-200 ring-1 ring-sky-500/35 transition hover:bg-sky-500/25 active:scale-[0.98] disabled:opacity-50 sm:px-3 sm:py-3.5 sm:text-sm"
            >
                Guardar <kbd class="ml-1 hidden rounded bg-slate-950/60 px-1.5 py-0.5 text-[11px] sm:inline">↑</kbd>
            </button>

            <button
                type="button"
                wire:click="decide('complete')"
                wire:loading.attr="disabled"
                class="rounded-2xl bg-emerald-500/15 px-2 py-3 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-500/35 transition hover:bg-emerald-500/25 active:scale-[0.98] disabled:opacity-50 sm:px-3 sm:py-3.5 sm:text-sm"
            >
                Completado <kbd class="ml-1 hidden rounded bg-slate-950/60 px-1.5 py-0.5 text-[11px] sm:inline">→</kbd>
            </button>
        </div>
    @endif
</section>
