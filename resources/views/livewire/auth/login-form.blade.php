<div class="mx-auto max-w-md">
    <div class="glass-panel p-7 sm:p-8">
        <div class="text-center">
            <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-400 via-indigo-500 to-violet-600 text-lg font-extrabold text-white shadow-lg shadow-sky-500/25 ring-1 ring-white/20">
                F
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white">Iniciar sesión</h1>
            <p class="mt-1 text-sm text-slate-400">
                Accede a tu biblioteca personal, listas y progreso de series.
            </p>
        </div>

        @if (session('auth_notice'))
            <div class="mt-5 rounded-xl border border-sky-400/30 bg-sky-500/10 px-4 py-3 text-xs text-sky-200">
                {{ session('auth_notice') }}
            </div>
        @endif

        <form wire:submit.prevent="login" class="mt-6 space-y-4">
            <div class="space-y-1.5">
                <label for="login-email" class="text-xs font-semibold text-slate-300">Correo electrónico</label>
                <input
                    id="login-email"
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    required
                    placeholder="tu@correo.com"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
                @error('email')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="login-password" class="text-xs font-semibold text-slate-300">Contraseña</label>
                <input
                    id="login-password"
                    type="password"
                    wire:model="password"
                    autocomplete="current-password"
                    required
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
                @error('password')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-300">
                <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded accent-sky-500">
                <span>Mantener sesión iniciada</span>
            </label>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 transition hover:brightness-110 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="login">Entrar</span>
                <span wire:loading wire:target="login">Iniciando sesión…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400">
            ¿Aún no tienes cuenta?
            <a href="{{ route('register') }}" class="font-semibold text-sky-300 transition hover:text-sky-200">
                Regístrate gratis
            </a>
        </p>
    </div>
</div>
