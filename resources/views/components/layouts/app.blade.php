<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#050814">
    <meta name="description" content="Frickend: seguimiento unificado de películas, series y videojuegos.">
    <title>{{ $title ?? 'Frickend' }}</title>

    {{-- Tipografía moderna --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- PWA --}}
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Frickend">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col text-slate-100 antialiased selection:bg-sky-500/30 selection:text-sky-100">
    <header class="sticky top-0 z-40 border-b border-white/[0.10] bg-[#0b1224]/90 shadow-lg shadow-black/35 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl flex-col gap-2.5 px-4 py-3 sm:px-6 md:flex-row md:items-center md:justify-between md:gap-4">
            {{-- Fila superior: Logo + Acciones de usuario (en móvil); en escritorio el nav va en medio --}}
            <div class="flex items-center justify-between gap-3 md:justify-start md:gap-6">
                <a href="{{ route('dashboard') }}" class="group flex shrink-0 items-center gap-2.5">
                    <span class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 via-indigo-500 to-violet-600 text-sm font-extrabold text-white shadow-lg shadow-sky-500/25 ring-1 ring-white/20 transition group-hover:scale-105">
                        F
                    </span>
                    <div class="flex flex-col">
                        <span class="text-base font-bold tracking-tight text-white">Frickend</span>
                        <span class="hidden text-[10px] font-medium uppercase tracking-widest text-slate-400 sm:block">Media Hub</span>
                    </div>
                </a>

                {{-- Acciones de usuario en móvil --}}
                <div class="flex items-center gap-2 md:hidden">
                    @auth
                        <livewire:notifications.notification-bell :key="'bell-mobile'" />
                        <a
                            href="{{ route('profile') }}"
                            title="Mi cuenta"
                            class="flex items-center gap-2 rounded-full border border-white/[0.08] bg-slate-900/70 py-1 pl-2.5 pr-1 text-xs"
                        >
                            <span class="max-w-[90px] truncate font-medium text-slate-200">{{ explode(' ', (string) auth()->user()->name)[0] }}</span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-gradient-to-br from-sky-500/30 to-violet-500/30 text-[11px] font-bold text-sky-200 ring-1 ring-white/15">
                                {{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}
                            </span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="rounded-xl border border-white/[0.08] bg-slate-900/70 px-2.5 py-1.5 text-xs font-medium text-slate-300"
                            >Salir</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="rounded-xl border border-white/10 bg-white/[0.05] px-3 py-1.5 text-xs font-semibold text-slate-200">
                            Entrar
                        </a>
                        <a href="{{ route('register') }}" class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-3 py-1.5 text-xs font-semibold text-white">
                            Registro
                        </a>
                    @endauth
                </div>
            </div>

            {{-- Navegación principal (grid limpio de 5 columnas en móvil, pill bar en escritorio) --}}
            <nav class="grid grid-cols-5 gap-1 rounded-xl border border-white/[0.07] bg-slate-900/60 p-1 text-xs backdrop-blur md:flex md:items-center md:text-sm">
                <a href="{{ route('dashboard') }}"
                   @class([
                       'flex flex-col items-center justify-center gap-0.5 rounded-lg px-2 py-1.5 font-medium transition md:flex-row md:gap-1.5 md:px-3',
                       request()->routeIs('dashboard')
                           ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-sm ring-1 ring-sky-400/30'
                           : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100',
                   ])>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span class="truncate text-[10px] md:text-sm">Inicio</span>
                </a>

                <a href="{{ route('library') }}"
                   @class([
                       'flex flex-col items-center justify-center gap-0.5 rounded-lg px-2 py-1.5 font-medium transition md:flex-row md:gap-1.5 md:px-3',
                       request()->routeIs('library')
                           ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-sm ring-1 ring-sky-400/30'
                           : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100',
                   ])>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                    <span class="truncate text-[10px] md:text-sm">Biblioteca</span>
                </a>

                <a href="{{ route('search') }}"
                   @class([
                       'flex flex-col items-center justify-center gap-0.5 rounded-lg px-2 py-1.5 font-medium transition md:flex-row md:gap-1.5 md:px-3',
                       request()->routeIs('search')
                           ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-sm ring-1 ring-sky-400/30'
                           : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100',
                   ])>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <span class="truncate text-[10px] md:text-sm">Buscar</span>
                </a>

                <a href="{{ route('burst') }}"
                   @class([
                       'flex flex-col items-center justify-center gap-0.5 rounded-lg px-2 py-1.5 font-medium transition md:flex-row md:gap-1.5 md:px-3',
                       request()->routeIs('burst')
                           ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-sm ring-1 ring-sky-400/30'
                           : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100',
                   ])>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    <span class="truncate text-[10px] md:text-sm">Ráfaga</span>
                </a>

                <a href="{{ route('lists.index') }}"
                   @class([
                       'flex flex-col items-center justify-center gap-0.5 rounded-lg px-2 py-1.5 font-medium transition md:flex-row md:gap-1.5 md:px-3',
                       request()->routeIs('lists.*')
                           ? 'bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-white shadow-sm ring-1 ring-sky-400/30'
                           : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100',
                   ])>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
                    <span class="truncate text-[10px] md:text-sm">Listas</span>
                </a>
            </nav>

            {{-- Acciones de usuario en escritorio --}}
            <div class="hidden items-center gap-2.5 md:flex">
                @auth
                    <livewire:notifications.notification-bell :key="'bell-desktop'" />
                    <a
                        href="{{ route('profile') }}"
                        title="Mi cuenta"
                        class="flex items-center gap-2.5 rounded-full border border-white/[0.08] bg-slate-900/70 py-1 pl-3 pr-1.5 text-sm transition hover:border-sky-400/35 hover:bg-slate-800/80"
                    >
                        <span class="text-xs font-medium text-slate-200">{{ auth()->user()->name }}</span>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-br from-sky-500/30 to-violet-500/30 text-xs font-bold text-sky-200 ring-1 ring-white/15">
                            {{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}
                        </span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-xl border border-white/[0.08] bg-slate-900/70 px-3 py-1.5 text-xs font-medium text-slate-300 transition hover:border-rose-400/30 hover:bg-rose-500/10 hover:text-rose-200"
                        >
                            Salir
                        </button>
                    </form>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/[0.12] hover:text-white"
                    >
                        Iniciar sesión
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-3.5 py-2 text-xs font-semibold text-white shadow-md shadow-sky-500/20 transition hover:brightness-110"
                    >
                        Registrarse
                    </a>
                @endauth
            </div>
        </div>
        <div class="pointer-events-none h-px w-full bg-gradient-to-r from-transparent via-sky-500/35 to-transparent"></div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:py-10">
        {{ $slot }}
    </main>

    <x-footer />

    <livewire:media.media-detail-modal />
    @auth
        <livewire:series.series-checklist-modal />
    @endauth
    <x-toast />
</body>
</html>
