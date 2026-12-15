<section class="mx-auto max-w-2xl space-y-6">
    {{-- Cabecera --}}
    <div class="glass-panel flex items-center gap-4 p-6">
        <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500/30 to-violet-500/30 text-xl font-extrabold text-sky-200 ring-1 ring-white/15">
            {{ strtoupper(substr((string) $user->name, 0, 1)) }}
        </span>
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-white">Mi cuenta</h1>
            <p class="text-sm text-slate-400">Actualiza tus datos personales, tu contraseña o elimina tu cuenta.</p>
        </div>
    </div>

    {{-- Datos personales (READ / UPDATE) --}}
    <form wire:submit.prevent="updateProfile" class="glass-panel space-y-4 p-6">
        <h2 class="text-base font-bold text-white">Información del perfil</h2>

        <div class="space-y-1.5">
            <label for="profile-name" class="text-xs font-semibold text-slate-300">Nombre</label>
            <input
                id="profile-name"
                type="text"
                wire:model="name"
                required
                class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-sky-400/50 focus:outline-none"
            >
            @error('name')
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="profile-email" class="text-xs font-semibold text-slate-300">Correo electrónico</label>
            <input
                id="profile-email"
                type="email"
                wire:model="email"
                required
                class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-sky-400/50 focus:outline-none"
            >
            @error('email')
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end pt-1">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:brightness-110 disabled:opacity-50"
            >
                Guardar cambios
            </button>
        </div>
    </form>

    {{-- Cambiar contraseña (UPDATE) --}}
    <form wire:submit.prevent="updatePassword" class="glass-panel space-y-4 p-6">
        <h2 class="text-base font-bold text-white">Cambiar contraseña</h2>

        <div class="space-y-1.5">
            <label for="current-password" class="text-xs font-semibold text-slate-300">Contraseña actual</label>
            <input
                id="current-password"
                type="password"
                wire:model="current_password"
                required
                class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-sky-400/50 focus:outline-none"
            >
            @error('current_password')
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="new-password" class="text-xs font-semibold text-slate-300">Nueva contraseña</label>
                <input
                    id="new-password"
                    type="password"
                    wire:model="new_password"
                    required
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-sky-400/50 focus:outline-none"
                >
                @error('new_password')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="new-password-confirm" class="text-xs font-semibold text-slate-300">Confirmar nueva contraseña</label>
                <input
                    id="new-password-confirm"
                    type="password"
                    wire:model="new_password_confirmation"
                    required
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-sky-400/50 focus:outline-none"
                >
            </div>
        </div>

        <div class="flex justify-end pt-1">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-xl bg-white/[0.08] px-5 py-2.5 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/[0.14] disabled:opacity-50"
            >
                Actualizar contraseña
            </button>
        </div>
    </form>

    {{-- Respaldo / Exportación de biblioteca --}}
    <div class="glass-panel space-y-4 p-6">
        <div>
            <h2 class="text-base font-bold text-white">Respaldo de tu biblioteca</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-400">
                Descarga una copia de tus películas, series (con capítulos vistos), videojuegos, calificaciones, notas y listas.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <a
                href="{{ route('profile.export', ['format' => 'json']) }}"
                class="flex items-center justify-between gap-3 rounded-xl border border-sky-400/30 bg-sky-500/10 px-4 py-3 text-left transition hover:border-sky-400/50 hover:bg-sky-500/20"
            >
                <div>
                    <p class="text-sm font-semibold text-sky-100">Exportar JSON</p>
                    <p class="text-[11px] text-slate-400">Respaldo completo con episodios y listas</p>
                </div>
                <svg class="h-5 w-5 shrink-0 text-sky-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
            </a>

            <a
                href="{{ route('profile.export', ['format' => 'csv']) }}"
                class="flex items-center justify-between gap-3 rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-left transition hover:border-emerald-400/50 hover:bg-emerald-500/20"
            >
                <div>
                    <p class="text-sm font-semibold text-emerald-100">Exportar CSV</p>
                    <p class="text-[11px] text-slate-400">Compatible con Excel y Google Sheets</p>
                </div>
                <svg class="h-5 w-5 shrink-0 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
            </a>
        </div>
    </div>

    {{-- Zona de peligro (DELETE) --}}
    <form wire:submit.prevent="deleteAccount" class="rounded-2xl border border-rose-500/25 bg-rose-950/20 p-6 backdrop-blur-md space-y-4">
        <div>
            <h2 class="text-base font-bold text-rose-200">Eliminar cuenta</h2>
            <p class="mt-1 text-xs text-rose-200/70">
                Esta acción eliminará permanentemente tu cuenta, tu biblioteca, tu historial de episodios y tus listas propias.
            </p>
        </div>

        <div class="space-y-1.5">
            <label for="delete-password" class="text-xs font-semibold text-rose-200">Confirma tu contraseña para eliminar</label>
            <input
                id="delete-password"
                type="password"
                wire:model="delete_password"
                required
                placeholder="Tu contraseña actual"
                class="w-full rounded-xl border border-rose-500/30 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-600 focus:border-rose-400 focus:outline-none"
            >
            @error('delete_password')
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button
                type="submit"
                wire:confirm="¿Seguro que deseas eliminar tu cuenta de forma permanente?"
                wire:loading.attr="disabled"
                class="rounded-xl bg-rose-500/20 px-5 py-2.5 text-xs font-semibold text-rose-200 ring-1 ring-rose-500/40 transition hover:bg-rose-500/30 disabled:opacity-50"
            >
                Eliminar cuenta definitivamente
            </button>
        </div>
    </form>
</section>
