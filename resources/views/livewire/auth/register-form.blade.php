<div class="mx-auto max-w-md">
    <div class="glass-panel p-7 sm:p-8">
        <div class="text-center">
            <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-400 via-indigo-500 to-violet-600 text-lg font-extrabold text-white shadow-lg shadow-sky-500/25 ring-1 ring-white/20">
                F
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white">Crear cuenta</h1>
            <p class="mt-1 text-sm text-slate-400">
                Empieza a organizar tus películas, series y videojuegos.
            </p>
        </div>

        <form wire:submit.prevent="register" class="mt-6 space-y-4">
            <div class="space-y-1.5">
                <label for="register-name" class="text-xs font-semibold text-slate-300">Nombre</label>
                <input
                    id="register-name"
                    type="text"
                    wire:model="name"
                    autocomplete="name"
                    required
                    placeholder="Tu nombre"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
                @error('name')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="register-email" class="text-xs font-semibold text-slate-300">Correo electrónico</label>
                <input
                    id="register-email"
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
                <label for="register-password" class="text-xs font-semibold text-slate-300">Contraseña</label>
                <input
                    id="register-password"
                    type="password"
                    wire:model="password"
                    autocomplete="new-password"
                    required
                    placeholder="Mínimo 8 caracteres"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
                @error('password')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="register-password-confirmation" class="text-xs font-semibold text-slate-300">Confirmar contraseña</label>
                <input
                    id="register-password-confirmation"
                    type="password"
                    wire:model="password_confirmation"
                    autocomplete="new-password"
                    required
                    placeholder="Repite tu contraseña"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 transition hover:brightness-110 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="register">Crear cuenta</span>
                <span wire:loading wire:target="register">Creando cuenta…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400">
            ¿Ya tienes una cuenta?
            <a href="{{ route('login') }}" class="font-semibold text-sky-300 transition hover:text-sky-200">
                Iniciar sesión
            </a>
        </p>
    </div>
</div>
