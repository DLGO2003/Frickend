@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\UserMediaTracking> $trackings */
@endphp

<section class="space-y-5" wire:key="notes-section">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        </span>
        <div>
            <h2 class="text-xl font-bold tracking-tight text-white">Notas de Retorno</h2>
            <p class="text-sm text-slate-400">Dónde lo dejaste exactamente, para retomarlo sin pensarlo dos veces.</p>
        </div>
    </div>

    @if ($trackings->isEmpty())
        <div class="glass-panel px-6 py-10 text-center text-sm text-slate-400">
            No tienes títulos en curso o en pausa. Las notas aparecerán aquí.
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($trackings as $tracking)
                <div
                    wire:key="note-{{ $tracking->id }}"
                    class="glass-card min-w-0 overflow-hidden p-4 hover:border-white/[0.14]"
                >
                    <div class="flex items-start gap-3.5">
                        @if ($tracking->mediaItem->poster_path)
                            <img
                                x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ $tracking->mediaItem->id }} })"
                                src="{{ $tracking->mediaItem->effectivePosterPath($tracking->custom_poster_path) }}"
                                alt="{{ $tracking->mediaItem->title }}"
                                loading="lazy"
                                class="h-16 w-11 shrink-0 cursor-pointer rounded-xl object-cover shadow-md ring-1 ring-white/15 transition hover:scale-105"
                            >
                        @endif

                        <div class="min-w-0 flex-1">
                            <p
                                x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ $tracking->mediaItem->id }} })"
                                class="cursor-pointer truncate text-sm font-bold text-white transition hover:text-sky-300"
                            >{{ $tracking->mediaItem->title }}</p>
                            <p class="mt-1 text-[11px]">
                                <span class="rounded-full px-2.5 py-0.5 font-medium ring-1 {{ $tracking->status->color() }}">{{ $tracking->status->label() }}</span>
                            </p>

                            @if ($editingId === $tracking->id)
                                <div
                                    class="mt-3 space-y-2"
                                    x-data="{ count: {{ mb_strlen((string) $tracking->context_note) }} }"
                                    wire:key="editing-{{ $tracking->id }}"
                                >
                                    <textarea
                                        wire:model="editingDraft"
                                        maxlength="500"
                                        rows="3"
                                        x-ref="noteInput"
                                        x-on:input="count = $event.target.value.length"
                                        x-init="$nextTick(() => $refs.noteInput.focus())"
                                        placeholder="Ej.: Me quedé en el jefe del cap 4…"
                                        class="w-full rounded-xl bg-slate-950/80 px-3 py-2 text-xs text-slate-100 ring-1 ring-white/10 placeholder:text-slate-600 focus:outline-none focus:ring-sky-400/50"
                                    ></textarea>

                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] text-slate-500" x-text="count + '/500'"></span>
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                wire:click="cancel"
                                                class="rounded-lg px-2.5 py-1 text-[11px] font-medium text-slate-300 ring-1 ring-white/10 transition hover:bg-white/[0.06]"
                                            >Cancelar</button>
                                            <button
                                                type="button"
                                                wire:click="save"
                                                wire:loading.attr="disabled"
                                                class="rounded-lg bg-sky-500/20 px-2.5 py-1 text-[11px] font-semibold text-sky-200 ring-1 ring-sky-500/35 transition hover:bg-sky-500/30 disabled:opacity-50"
                                            >Guardar</button>
                                        </div>
                                    </div>

                                    @error('editingDraft')
                                        <p class="text-[11px] text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>
                            @elseif ($tracking->hasContextNote())
                                <p class="mt-3 rounded-xl border border-amber-400/20 bg-amber-500/10 px-3 py-2 text-xs leading-relaxed text-amber-100">
                                    {{ $tracking->context_note }}
                                </p>

                                <div class="mt-2.5 flex gap-2">
                                    <button
                                        type="button"
                                        wire:click="edit({{ $tracking->id }})"
                                        class="rounded-lg px-2.5 py-1 text-[11px] font-medium text-slate-300 ring-1 ring-white/10 transition hover:bg-white/[0.06]"
                                    >Editar</button>
                                    <button
                                        type="button"
                                        wire:click="clear({{ $tracking->id }})"
                                        wire:confirm="¿Eliminar esta nota de retorno?"
                                        class="rounded-lg px-2.5 py-1 text-[11px] font-medium text-rose-300 ring-1 ring-rose-500/25 transition hover:bg-rose-500/15"
                                    >Eliminar</button>
                                </div>
                            @else
                                <button
                                    type="button"
                                    wire:click="edit({{ $tracking->id }})"
                                    class="mt-3 w-full rounded-xl border border-dashed border-white/15 bg-white/[0.02] px-3 py-2 text-xs font-medium text-slate-400 transition hover:border-sky-400/40 hover:bg-sky-500/5 hover:text-sky-200"
                                >
                                    + Añadir nota de retorno
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
