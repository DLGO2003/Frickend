<section class="space-y-5" aria-busy="true" aria-label="Cargando Radar Semanal">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/15 text-violet-300 ring-1 ring-violet-500/30">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
        </span>
        <div>
            <h2 class="text-xl font-bold tracking-tight text-white">Radar Semanal</h2>
            <p class="text-sm text-slate-400">Cargando próximos capítulos, temporadas y estrenos…</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @for ($card = 0; $card < 3; $card++)
            <div class="glass-panel flex flex-col p-4 sm:p-5 animate-pulse">
                <div class="flex items-center justify-between border-b border-white/[0.06] pb-3.5">
                    <div class="h-4 w-40 rounded bg-slate-800/90"></div>
                    <div class="h-5 w-8 rounded-full bg-slate-800/90"></div>
                </div>
                <div class="mt-4 space-y-3">
                    @for ($row = 0; $row < 3; $row++)
                        <div class="flex items-center gap-3 rounded-xl border border-white/[0.04] bg-slate-950/40 p-2.5">
                            <div class="h-14 w-10 shrink-0 rounded-lg bg-slate-800/90"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-3.5 w-3/4 rounded bg-slate-800/90"></div>
                                <div class="h-3 w-1/2 rounded bg-slate-800/70"></div>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        @endfor
    </div>
</section>
