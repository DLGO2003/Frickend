<x-layouts.app>
    @auth
        <div class="space-y-10">
            <livewire:dashboard.dashboard-hero />
            <livewire:dashboard.continue-watching />
            <livewire:dashboard.weekly-radar lazy />
        </div>
    @else
        {{-- Vista pública informativa (sin iniciar sesión) --}}
        <div class="space-y-10">
            <section class="glass-panel relative overflow-hidden p-8 sm:p-12">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-sky-500/15 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-violet-500/15 blur-3xl"></div>

                <div class="relative max-w-3xl space-y-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.05] px-3.5 py-1 text-xs font-semibold text-sky-300">
                        Películas · Series · Videojuegos
                    </span>

                    <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                        Tu universo de entretenimiento, organizado en un solo lugar.
                    </h1>

                    <p class="text-base leading-relaxed text-slate-300 sm:text-lg">
                        Frickend unifica tus películas, series y videojuegos en una biblioteca personal:
                        marca títulos vistos o jugados, crea tu lista de deseos, lleva el control capítulo
                        por capítulo y descubre qué se estrena esta semana.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 transition hover:brightness-110"
                        >
                            Crear cuenta gratis
                        </a>

                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.07] px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/[0.12]"
                        >
                            Iniciar sesión
                        </a>

                        <a
                            href="{{ route('search') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-slate-950/60 px-5 py-3 text-sm font-medium text-slate-300 transition hover:border-sky-400/40 hover:text-white"
                        >
                            Explorar buscador →
                        </a>
                    </div>
                </div>
            </section>

            {{-- Los 3 pilares --}}
            <section class="grid gap-5 md:grid-cols-3">
                <div class="glass-card p-6 space-y-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-violet-500/15 text-violet-300 ring-1 ring-violet-500/30">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18"/><path d="M3 7.5h4"/><path d="M3 12h18"/><path d="M3 16.5h4"/><path d="M17 3v18"/><path d="M17 7.5h4"/><path d="M17 16.5h4"/></svg>
                    </span>
                    <h2 class="text-lg font-bold text-white">Películas</h2>
                    <p class="text-sm leading-relaxed text-slate-400">
                        Lleva un registro limpio de todas las películas que ya viste y guarda en tu lista de deseos las que quieres ver próximamente.
                    </p>
                </div>

                <div class="glass-card p-6 space-y-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>
                    </span>
                    <h2 class="text-lg font-bold text-white">Series</h2>
                    <p class="text-sm leading-relaxed text-slate-400">
                        Controla tu avance con checklist interactivo por temporada y por capítulo individual, avance rápido +1 Ep y alertas de estrenos.
                    </p>
                </div>

                <div class="glass-card p-6 space-y-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="6" x2="10" y1="12" y2="12"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="15" x2="15.01" y1="13" y2="13"/><line x1="18" x2="18.01" y1="11" y2="11"/><rect width="20" height="12" x="2" y="6" rx="2"/></svg>
                    </span>
                    <h2 class="text-lg font-bold text-white">Videojuegos</h2>
                    <p class="text-sm leading-relaxed text-slate-400">
                        Organiza los juegos que estás jugando ahora, los que ya terminaste y tu lista de deseos, con progreso y notas de retorno.
                    </p>
                </div>
            </section>

            {{-- Funciones destacadas --}}
            <section class="glass-panel grid gap-6 p-6 sm:grid-cols-3 sm:p-8">
                <div class="space-y-1.5">
                    <h3 class="text-sm font-bold text-white">Modo Ráfaga</h3>
                    <p class="text-xs leading-relaxed text-slate-400">
                        Calibra títulos populares en segundos usando solo las flechas del teclado para poblar tu biblioteca al instante.
                    </p>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-sm font-bold text-white">Sagas y Listas Co-op</h3>
                    <p class="text-xs leading-relaxed text-slate-400">
                        Crea sagas en orden cronológico o listas compartidas donde el progreso se sincroniza automáticamente con tus amigos.
                    </p>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-sm font-bold text-white">Notas de Retorno</h3>
                    <p class="text-xs leading-relaxed text-slate-400">
                        Anota el minuto exacto o el jefe donde te quedaste para retomar cualquier partida o serie sin perder el hilo.
                    </p>
                </div>
            </section>
        </div>
    @endauth
</x-layouts.app>
