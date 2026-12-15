@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="flex flex-col items-center justify-between gap-3 pt-4 sm:flex-row">
        <p class="text-xs text-slate-400">
            Mostrando
            <span class="font-semibold text-slate-200">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-slate-200">{{ $paginator->lastItem() }}</span>
            de
            <span class="font-semibold text-slate-200">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="cursor-not-allowed rounded-xl border border-white/[0.06] bg-slate-900/40 px-3 py-1.5 text-xs font-medium text-slate-600">
                    ← Anterior
                </span>
            @else
                <button
                    type="button"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled"
                    class="rounded-xl border border-white/10 bg-slate-900/75 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.08]"
                >
                    ← Anterior
                </button>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs text-slate-500">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span
                                aria-current="page"
                                class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm shadow-sky-500/25"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <button
                                type="button"
                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                wire:loading.attr="disabled"
                                class="rounded-xl border border-white/10 bg-slate-900/75 px-3 py-1.5 text-xs font-medium text-slate-300 transition hover:border-sky-400/40 hover:bg-white/[0.08] hover:text-white"
                            >
                                {{ $page }}
                            </button>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <button
                    type="button"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled"
                    class="rounded-xl border border-white/10 bg-slate-900/75 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-sky-400/40 hover:bg-white/[0.08]"
                >
                    Siguiente →
                </button>
            @else
                <span class="cursor-not-allowed rounded-xl border border-white/[0.06] bg-slate-900/40 px-3 py-1.5 text-xs font-medium text-slate-600">
                    Siguiente →
                </span>
            @endif
        </div>
    </nav>
@endif
