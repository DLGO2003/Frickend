@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator<\App\Models\CustomList> $lists */
    /** @var list<\App\Enums\CustomListType> $types */
    /** @var string $acceptedStatus */
@endphp

<section class="space-y-8">
    <div class="glass-panel flex items-center gap-3.5 p-6">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/20 to-sky-500/20 text-emerald-300 ring-1 ring-white/15">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
        </span>
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-white">Listas</h1>
            <p class="mt-0.5 text-sm text-slate-400">
                Colecciones estándar, sagas en orden cronológico y listas compartidas con progreso grupal y confirmación.
            </p>
        </div>
    </div>

    {{-- Crear lista --}}
    <form wire:submit.prevent="create" class="glass-panel space-y-3 p-5">
        <h2 class="text-sm font-semibold text-slate-100">Nueva lista</h2>

        <div class="grid gap-3 sm:grid-cols-[1fr_210px_auto]">
            <input
                type="text"
                wire:model="name"
                maxlength="120"
                placeholder="Mi saga favorita, Maratón de invierno…"
                class="rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-slate-100 placeholder:text-slate-600 focus:border-sky-400/50 focus:outline-none"
            >

            <select
                wire:model.live="type"
                class="rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2.5 text-sm text-slate-100 focus:border-sky-400/50 focus:outline-none"
            >
                @foreach ($types as $typeOption)
                    <option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</option>
                @endforeach
            </select>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:brightness-110 disabled:opacity-50"
            >
                {{ $type === 'coop' ? 'Enviar invitación' : 'Crear' }}
            </button>
        </div>

        @if ($type === 'coop')
            <div class="space-y-1.5 rounded-xl border border-emerald-500/20 bg-emerald-500/[0.05] p-3.5">
                <label for="coop-invite-email" class="block text-xs font-semibold text-emerald-200">
                    Correo del colaborador a invitar
                </label>
                <input
                    id="coop-invite-email"
                    type="email"
                    wire:model="collaboratorEmail"
                    placeholder="amigo@correo.com"
                    class="w-full rounded-xl border border-white/10 bg-slate-950/80 px-3.5 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-emerald-400/50 focus:outline-none"
                >
                <p class="text-[11px] text-slate-400">
                    Le llegará una alerta a su campana para confirmar. Si rechaza la invitación, la lista compartida no se creará.
                </p>
                @error('collaboratorEmail')
                    <p class="text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @error('name')
            <p class="text-xs text-rose-400">{{ $message }}</p>
        @enderror
        @error('type')
            <p class="text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </form>

    {{-- Listado --}}
    @if ($lists->isEmpty())
        <div class="glass-panel px-6 py-12 text-center text-sm text-slate-400">
            Aún no hay listas visibles. Crea la primera arriba.
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($lists as $list)
                @php
                    $acceptedCount = $list->collaboratorRecords->where('status', $acceptedStatus)->count();
                    $pendingActivation = $list->isPendingActivation();
                @endphp

                <div
                    wire:key="list-{{ $list->id }}"
                    class="glass-card group relative min-w-0 overflow-hidden p-5 hover:-translate-y-0.5 hover:border-sky-400/30"
                >
                    <a href="{{ route('lists.show', $list) }}" class="block">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="truncate text-base font-bold text-white" title="{{ $list->name }}">
                                {{ $list->name }}
                            </h3>
                            <span @class([
                                'shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1',
                                match ($list->type) {
                                    \App\Enums\CustomListType::Standard => 'bg-slate-500/15 text-slate-300 ring-slate-500/30',
                                    \App\Enums\CustomListType::ChronologicalSaga => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
                                    \App\Enums\CustomListType::Coop => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
                                },
                            ])>{{ $list->type->label() }}</span>
                        </div>

                        <p class="mt-2.5 text-xs text-slate-400">
                            {{ $list->items_count }} títulos · de {{ $list->owner->name }}
                            @if ($acceptedCount > 0)
                                · {{ $acceptedCount }} colaborador(es)
                            @endif
                        </p>

                        @if ($pendingActivation)
                            <p class="mt-1.5 text-[11px] font-medium text-amber-300">
                                ⏳ Esperando confirmación del invitado
                            </p>
                        @elseif ($list->type->supportsProgressSync())
                            <p class="mt-1.5 text-[11px] font-medium text-emerald-300">
                                ● Progreso compartido activo
                            </p>
                        @endif
                    </a>

                    @if ($list->user_id === auth()->id())
                        <button
                            type="button"
                            wire:click="delete({{ $list->id }})"
                            wire:confirm="¿Eliminar la lista {{ $list->name }}?"
                            class="absolute bottom-4 right-4 rounded-lg px-2.5 py-1 text-[11px] font-medium text-rose-300 opacity-100 ring-1 ring-rose-500/25 transition hover:bg-rose-500/15 md:opacity-0 md:group-hover:opacity-100"
                        >
                            Eliminar
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        {{ $lists->links('components.pagination') }}
    @endif
</section>
