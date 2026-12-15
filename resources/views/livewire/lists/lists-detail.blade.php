@php
    /** @var \App\Models\CustomList $list */
    /** @var \Illuminate\Support\Collection<int, \App\Models\MediaItem> $available */
    /** @var bool $canEdit */
    /** @var bool $isOwner */
    /** @var array<int, array<string, mixed>> $coopSummary */
    /** @var bool $isPendingActivation */
@endphp

<section class="space-y-8">
    {{-- Cabecera --}}
    <div class="glass-panel flex flex-wrap items-start justify-between gap-4 p-6">
        <div>
            <a href="{{ route('lists.index') }}" class="text-xs text-slate-400 transition hover:text-slate-200">← Volver a Listas</a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-100">{{ $list->name }}</h1>
            <p class="mt-1 text-sm text-slate-400">
                {{ $list->type->label() }} · de {{ $list->owner->name }}
                @if ($list->description)
                    · {{ $list->description }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($list->type->supportsProgressSync())
                <span class="rounded-lg bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-500/30">
                    Progreso grupal · Calificación independiente
                </span>
            @endif

            @if ($isOwner)
                <button
                    type="button"
                    wire:click="deleteList"
                    wire:confirm="¿Eliminar esta lista y todos sus títulos?"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-300 ring-1 ring-rose-500/20 transition hover:bg-rose-500/10"
                >
                    Eliminar lista
                </button>
            @endif
        </div>
    </div>

    @if ($isPendingActivation)
        <div class="rounded-2xl border border-amber-400/30 bg-amber-500/10 px-5 py-4 text-xs text-amber-200">
            <strong class="font-semibold">⏳ Esperando confirmación del colaborador:</strong>
            la invitación fue enviada a su campana de notificaciones. Si la rechaza, esta lista compartida se eliminará automáticamente.
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
        {{-- Ítems --}}
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-200">
                    Títulos
                    <span class="ml-2 rounded-full bg-slate-800 px-2 py-0.5 text-[11px] font-medium text-slate-300">{{ $list->items->count() }}</span>
                </h2>

                @if ($list->type->supportsProgressSync())
                    <div class="flex items-center gap-3 text-[11px] text-slate-400">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            Visto por todos
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full bg-sky-400"></span>
                            Al menos uno lo vio
                        </span>
                    </div>
                @endif
            </div>

            @if ($list->items->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-800 px-6 py-10 text-center text-sm text-slate-400">
                    La lista está vacía. Añade títulos desde tu biblioteca en el panel lateral o desde cualquier carta.
                </div>
            @else
                <ol class="space-y-3">
                    @foreach ($list->items as $position => $item)
                        @php
                            $media = $item->mediaItem;
                            $group = $coopSummary[$media->id] ?? null;
                        @endphp

                        <li
                            wire:key="item-{{ $item->id }}"
                            class="glass-card p-3.5 hover:border-white/15"
                        >
                            <div class="flex items-center gap-3">
                                @if ($list->type->supportsManualOrder())
                                    <span class="w-7 shrink-0 text-center text-sm font-bold text-slate-500">{{ $position + 1 }}</span>
                                @endif

                                @if ($media->poster_path)
                                    <img
                                        x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ $media->id }} })"
                                        src="{{ $media->effectivePosterPath() }}"
                                        alt="{{ $media->title }}"
                                        loading="lazy"
                                        class="h-14 w-10 shrink-0 cursor-pointer rounded-lg object-cover ring-1 ring-white/10 transition hover:scale-105"
                                    >
                                @endif

                                <div
                                    x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ $media->id }} })"
                                    class="min-w-0 flex-1 cursor-pointer"
                                >
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-slate-100 transition hover:text-sky-300">{{ $media->title }}</p>
                                        @if ($group !== null && $group['all_completed'])
                                            <span class="rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-bold text-emerald-200 ring-1 ring-emerald-400/40">
                                                ✓ Completado por todos
                                            </span>
                                        @elseif ($group !== null && $group['any_completed'])
                                            <span class="rounded-full bg-sky-500/20 px-2 py-0.5 text-[10px] font-semibold text-sky-200 ring-1 ring-sky-400/35">
                                                En progreso grupal
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-400">
                                        {{ $media->type->label() }}
                                        @if ($item->season_number !== null)
                                            · Temporada {{ $item->season_number }}
                                        @endif
                                        @if ($media->release_year !== null)
                                            · {{ $media->release_year }}
                                        @endif
                                    </p>
                                </div>

                                @if ($canEdit)
                                    <div class="flex shrink-0 items-center gap-1">
                                        @if ($list->type->supportsManualOrder())
                                            <button
                                                type="button"
                                                wire:click="moveUp({{ $item->id }})"
                                                class="rounded-md px-2 py-1 text-xs text-slate-300 ring-1 ring-white/10 transition hover:bg-slate-800"
                                                aria-label="Subir en el orden"
                                            >↑</button>
                                            <button
                                                type="button"
                                                wire:click="moveDown({{ $item->id }})"
                                                class="rounded-md px-2 py-1 text-xs text-slate-300 ring-1 ring-white/10 transition hover:bg-slate-800"
                                                aria-label="Bajar en el orden"
                                            >↓</button>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="removeItem({{ $item->id }})"
                                            class="rounded-md px-2 py-1 text-xs text-rose-300 ring-1 ring-rose-500/20 transition hover:bg-rose-500/10"
                                        >✕</button>
                                    </div>
                                @endif
                            </div>

                            {{-- Barra de progreso colectivo (solo listas compartidas Co-op) --}}
                            @if ($group !== null)
                                <div class="mt-3 space-y-2 border-t border-white/[0.06] pt-3">
                                    {{-- Barra dual: capa parcial (al menos 1 lo vio) + capa consenso (todos lo vieron) --}}
                                    <div class="relative h-2 w-full overflow-hidden rounded-full bg-slate-800/90">
                                        @if ($group['partial_percent'] > 0)
                                            <div
                                                class="absolute inset-y-0 left-0 rounded-full bg-sky-400/65 transition-[width] duration-500"
                                                style="width: {{ $group['partial_percent'] }}%"
                                            ></div>
                                        @endif
                                        @if ($group['consensus_percent'] > 0)
                                            <div
                                                class="absolute inset-y-0 left-0 rounded-full bg-emerald-400 transition-[width] duration-500"
                                                style="width: {{ $group['consensus_percent'] }}%"
                                            ></div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                        @if ($group['kind'] === 'tv' && $group['total_episodes'] > 0)
                                            <span class="font-medium text-slate-300">
                                                Consenso: <strong class="text-emerald-300">{{ $group['consensus_episodes'] }}/{{ $group['total_episodes'] }}</strong>
                                                @if ($group['any_episodes'] > $group['consensus_episodes'])
                                                    · <span class="text-sky-300">Al menos 1 vio: {{ $group['any_episodes'] }}/{{ $group['total_episodes'] }}</span>
                                                @endif
                                            </span>
                                        @else
                                            <span class="font-medium text-slate-300">
                                                @if ($group['all_completed'])
                                                    <strong class="text-emerald-300">{{ $group['completed_by_count'] }}/{{ $group['total_participants'] }} vieron · Completado</strong>
                                                @elseif ($group['any_completed'])
                                                    <strong class="text-sky-300">{{ $group['completed_by_count'] }}/{{ $group['total_participants'] }} lo marcaron visto</strong> · faltan los demás
                                                @else
                                                    0/{{ $group['total_participants'] }} vieron · Pendiente
                                                @endif
                                            </span>
                                        @endif

                                        {{-- Estado y calificación independiente por integrante --}}
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($group['members'] as $member)
                                                <span @class([
                                                    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium ring-1',
                                                    $member['done']
                                                        ? 'bg-emerald-500/15 text-emerald-200 ring-emerald-400/30'
                                                        : 'bg-slate-900/80 text-slate-400 ring-white/10',
                                                ])>
                                                    <span>{{ $member['name'] }}:</span>
                                                    @if ($group['kind'] === 'tv' && $group['total_episodes'] > 0)
                                                        <span>{{ $member['watched_count'] }}/{{ $group['total_episodes'] }}</span>
                                                    @else
                                                        <span>{{ $member['done'] ? '✓' : 'pend.' }}</span>
                                                    @endif
                                                    @if ($member['rating'] !== null)
                                                        <span class="text-amber-300">★{{ $member['rating'] }}</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        {{-- Panel lateral: añadir títulos y colaboradores --}}
        <div class="space-y-6">
            @if ($canEdit)
                <div class="glass-panel p-5">
                    <h2 class="text-sm font-semibold text-slate-100">Añadir desde tu biblioteca</h2>

                    @if ($available->isEmpty())
                        <p class="mt-3 text-xs text-slate-500">No tienes más títulos siguiendo. Busca o calibra algunos primero.</p>
                    @else
                        <select
                            wire:model="newItemId"
                            class="mt-3 w-full rounded-lg bg-slate-950/80 px-3 py-2 text-sm text-slate-100 ring-1 ring-white/10 focus:outline-none focus:ring-sky-500/40"
                        >
                            <option value="0">Elige un título…</option>
                            @foreach ($available as $media)
                                <option value="{{ $media->id }}">{{ $media->title }} ({{ $media->type->label() }})</option>
                            @endforeach
                        </select>

                        <button
                            type="button"
                            wire:click="addItem"
                            wire:loading.attr="disabled"
                            class="mt-2 w-full rounded-lg bg-sky-500/20 px-3 py-2 text-sm font-semibold text-sky-200 ring-1 ring-sky-500/30 transition hover:bg-sky-500/30 disabled:opacity-50"
                        >
                            Añadir a la lista
                        </button>

                        @error('newItemId')
                            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            @endif

            <div class="glass-panel p-5">
                <h2 class="text-sm font-semibold text-slate-100">Participantes</h2>

                <ul class="mt-3 space-y-2.5">
                    {{-- Propietario --}}
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <div class="min-w-0">
                            <p class="truncate text-slate-100">{{ $list->owner->name }}</p>
                            <p class="text-[11px] text-sky-300">Propietario</p>
                        </div>
                        <span class="rounded-full bg-sky-500/15 px-2 py-0.5 text-[10px] font-semibold text-sky-200 ring-1 ring-sky-400/30">
                            Activo
                        </span>
                    </li>

                    @foreach ($list->collaboratorRecords as $record)
                        <li class="flex items-center justify-between gap-2 border-t border-white/[0.05] pt-2.5 text-sm">
                            <div class="min-w-0">
                                <p class="truncate text-slate-200">{{ $record->user->name }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ $record->role->label() }} ·
                                    @if ($record->isPending())
                                        <span class="text-amber-300">Pendiente de confirmar</span>
                                    @else
                                        <span class="text-emerald-300">Aceptado</span>
                                    @endif
                                </p>
                            </div>

                            @if ($canEdit)
                                <button
                                    type="button"
                                    wire:click="removeCollaborator({{ $record->user_id }})"
                                    class="rounded-md px-2 py-1 text-[11px] text-rose-300 ring-1 ring-rose-500/20 transition hover:bg-rose-500/10"
                                >{{ $record->isPending() ? 'Cancelar' : 'Quitar' }}</button>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($canEdit)
                    <div class="mt-4 space-y-2 border-t border-white/[0.06] pt-4">
                        <input
                            type="email"
                            wire:model="collaboratorEmail"
                            placeholder="email@ejemplo.com"
                            class="w-full rounded-lg bg-slate-950/80 px-3 py-2 text-sm text-slate-100 ring-1 ring-white/10 placeholder:text-slate-600 focus:outline-none focus:ring-sky-500/40"
                        >
                        <button
                            type="button"
                            wire:click="addCollaborator"
                            wire:loading.attr="disabled"
                            class="w-full rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-slate-700 disabled:opacity-50"
                        >
                            Invitar colaborador
                        </button>

                        @error('collaboratorEmail')
                            <p class="text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
