<x-layouts.app title="Créditos · Frickend">
    <article class="mx-auto max-w-4xl space-y-8">
        <header class="glass-panel p-6 sm:p-8 space-y-3">
            <span class="inline-flex items-center rounded-full border border-emerald-400/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                Atribución y APIs
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Créditos y Fuentes de Datos
            </h1>
            <p class="text-sm text-slate-400">
                Frickend integra información pública de catálogos externos para ofrecer fichas actualizadas,
                portadas, calendarios de episodios y disponibilidad en plataformas.
            </p>
        </header>

        <div class="glass-panel divide-y divide-white/[0.06] p-6 sm:p-8 space-y-6 text-sm leading-relaxed text-slate-300">
            {{-- TMDB --}}
            <section class="space-y-4">
                <div class="flex flex-wrap items-center gap-3.5">
                    <a
                        href="https://www.themoviedb.org/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="The Movie Database (TMDB)"
                        class="inline-flex shrink-0 items-center rounded-xl border border-white/10 bg-slate-900/90 px-3 py-2 transition hover:border-sky-400/40"
                    >
                        <svg class="h-5 w-auto" viewBox="0 0 190 24" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TMDB">
                            <defs>
                                <linearGradient id="tmdb-credits-grad" x1="0" y1="0" x2="190" y2="24" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#90cea1"/>
                                    <stop offset="56%" stop-color="#3cbec9"/>
                                    <stop offset="100%" stop-color="#00b3e5"/>
                                </linearGradient>
                            </defs>
                            <text x="0" y="18" fill="url(#tmdb-credits-grad)" font-family="Plus Jakarta Sans, system-ui, sans-serif" font-size="18" font-weight="800" letter-spacing="1.5">TMDB</text>
                            <rect x="68" y="4" width="44" height="16" rx="8" fill="url(#tmdb-credits-grad)"/>
                            <text x="120" y="16" fill="#94a3b8" font-family="Plus Jakarta Sans, system-ui, sans-serif" font-size="10" font-weight="700" letter-spacing="1.2">API</text>
                        </svg>
                    </a>
                    <h2 class="text-base font-bold text-white">The Movie Database (TMDB)</h2>
                </div>

                <p class="rounded-xl border border-sky-400/20 bg-sky-500/5 px-4 py-3 text-slate-200">
                    <strong>This product uses the TMDB API but is not endorsed or certified by TMDB.</strong>
                    <span class="mt-1 block text-xs text-slate-400">
                        Este producto utiliza la API de TMDB, pero no está avalado ni certificado por TMDB.
                    </span>
                </p>

                <p>
                    Los metadatos de películas y series, sinopsis, géneros, duraciones, temporadas, fechas de
                    emisión de episodios y carátulas oficiales proceden de la API de
                    <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer" class="font-semibold text-sky-300 hover:text-sky-200">TMDB</a>.
                </p>
            </section>

            {{-- IGDB --}}
            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">IGDB (Internet Game Database)</h2>
                <p>
                    Los datos de videojuegos, fechas de lanzamiento, plataformas, desarrolladores, géneros,
                    carátulas y capturas provienen de la API v4 de
                    <a href="https://www.igdb.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-emerald-300 hover:text-emerald-200">IGDB</a>
                    (Twitch Interactive, Inc.).
                </p>
            </section>

            {{-- JustWatch --}}
            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">JustWatch</h2>
                <p>
                    La información de disponibilidad en plataformas de streaming (suscripción, alquiler o compra
                    por región) es proporcionada por
                    <a href="https://www.justwatch.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-300 hover:text-amber-200">JustWatch</a>
                    a través de los proveedores de TMDB.
                </p>
            </section>

            {{-- Autoría del proyecto --}}
            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">Desarrollo del proyecto</h2>
                <p>
                    Frickend es una aplicación web (PWA) desarrollada por <strong class="text-white">Daniel Gutiérrez</strong>
                    con Laravel, Livewire, Alpine.js, Tailwind CSS y MySQL.
                </p>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <a href="{{ route('dashboard') }}" class="font-semibold text-sky-300 transition hover:text-sky-200">← Volver al inicio</a>
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="font-semibold text-slate-300 transition hover:text-white">Política de Privacidad</a>
                <a href="{{ route('legal.terms') }}" class="font-semibold text-slate-300 transition hover:text-white">Términos de Uso</a>
            </div>
        </div>
    </article>
</x-layouts.app>
