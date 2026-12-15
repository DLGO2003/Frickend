<footer class="relative mt-16 border-t border-white/[0.09] bg-[#03050d]">
    <div class="pointer-events-none h-px w-full bg-gradient-to-r from-transparent via-sky-500/30 to-transparent"></div>
    <div class="mx-auto max-w-7xl px-4 py-9 sm:px-6 sm:py-10">
        <div class="grid gap-8 md:grid-cols-[1.5fr_1fr] md:items-center">
            {{-- Identidad del proyecto --}}
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 via-indigo-500 to-violet-600 text-sm font-extrabold text-white shadow-lg shadow-sky-500/20 ring-1 ring-white/20">
                        F
                    </span>
                    <div class="flex items-center gap-2.5">
                        <span class="text-lg font-bold tracking-tight text-white">Frickend</span>
                        <span class="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                            Media Hub
                        </span>
                    </div>
                </div>

                <p class="max-w-xl text-sm leading-relaxed text-slate-400">
                    Tu centro personal para organizar películas, llevar el seguimiento capítulo por capítulo de tus series
                    y controlar el progreso de tus videojuegos, listas y próximos estrenos en un solo lugar.
                </p>
            </div>

            {{-- Botones sociales / portafolio + correo debajo --}}
            <div class="flex flex-col gap-3 md:items-end">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Conecta con el creador
                </span>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="https://github.com/DLGO2003"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-slate-900/80 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-white/25 hover:bg-white/[0.08] hover:text-white"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844a9.59 9.59 0 0 1 2.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.02 10.02 0 0 0 22 12.017C22 6.484 17.522 2 12 2Z"/></svg>
                        <span>GitHub</span>
                    </a>

                    <a
                        href="https://portfolio-daniel.homelabvps.dev/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-xl border border-sky-400/30 bg-sky-500/15 px-4 py-2 text-sm font-semibold text-sky-200 transition hover:border-sky-400/50 hover:bg-sky-500/25 hover:text-white"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                        <span>Portafolio</span>
                    </a>
                </div>

                <a
                    href="mailto:danileogutierrez@gmail.com"
                    class="inline-flex items-center gap-2 text-xs font-medium text-slate-300 transition hover:text-sky-300"
                >
                    <svg class="h-3.5 w-3.5 shrink-0 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <span>danileogutierrez@gmail.com</span>
                </a>
            </div>
        </div>

        {{-- Franja inferior: enlaces legales y copyright --}}
        <div class="mt-7 flex flex-col gap-3 border-t border-white/[0.06] pt-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                © {{ now()->year }} Frickend · Desarrollado por Daniel Gutiérrez.
            </p>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium">
                <a
                    href="{{ route('legal.credits') }}"
                    class="text-slate-300 transition hover:text-sky-300"
                >
                    Créditos
                </a>
                <a
                    href="{{ route('legal.privacy') }}"
                    class="text-slate-300 transition hover:text-sky-300"
                >
                    Política de Privacidad
                </a>
                <a
                    href="{{ route('legal.terms') }}"
                    class="text-slate-300 transition hover:text-sky-300"
                >
                    Términos de Uso
                </a>
            </div>
        </div>
    </div>
</footer>
