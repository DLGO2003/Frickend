@php
    /** @var list<array<string, mixed>> $seriesItems */
    /** @var list<array<string, mixed>> $movieItems */
    /** @var list<array<string, mixed>> $gameItems */
    /** @var int $cardLimit */
    /** @var array<string, mixed>|null $modalConfig */

    $cards = [
        [
            'key' => 'series',
            'title' => 'Series · capítulos y temporadas',
            'dot' => 'bg-sky-400',
            'badge' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
            'hoverBorder' => 'hover:border-sky-400/35',
            'itemHover' => 'hover:border-sky-400/35',
            'empty' => 'Sin capítulos ni temporadas próximas por estrenar.',
            'items' => $seriesItems,
        ],
        [
            'key' => 'movies',
            'title' => 'Películas · próximos estrenos',
            'dot' => 'bg-violet-400',
            'badge' => 'bg-violet-500/15 text-violet-300 ring-violet-500/30',
            'hoverBorder' => 'hover:border-violet-400/35',
            'itemHover' => 'hover:border-violet-400/35',
            'empty' => 'Sin estrenos de películas planificados.',
            'items' => $movieItems,
        ],
        [
            'key' => 'games',
            'title' => 'Videojuegos · próximos estrenos',
            'dot' => 'bg-emerald-400',
            'badge' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
            'hoverBorder' => 'hover:border-emerald-400/35',
            'itemHover' => 'hover:border-emerald-400/35',
            'empty' => 'Sin estrenos de videojuegos planificados.',
            'items' => $gameItems,
        ],
    ];
@endphp

<section class="space-y-5" wire:key="radar-section" wire:poll.15m @@keydown.escape.window="if ($wire.activeModal) $wire.closeModal()">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/15 text-violet-300 ring-1 ring-violet-500/30">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
        </span>
        <div>
            <h2 class="text-xl font-bold tracking-tight text-white">Radar Semanal</h2>
            <p class="text-sm text-slate-400">Próximos capítulos o temporadas de tus series y estrenos de películas y videojuegos.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @foreach ($cards as $card)
            @php
                $total = count($card['items']);
                $preview = array_slice($card['items'], 0, $cardLimit);
                $remaining = max(0, $total - $cardLimit);
            @endphp

            <div
                wire:key="radar-card-{{ $card['key'] }}"
                wire:click="openModal('{{ $card['key'] }}')"
                role="button"
                tabindex="0"
                class="glass-panel group flex min-w-0 cursor-pointer flex-col overflow-hidden p-4 transition duration-200 sm:p-5 {{ $card['hoverBorder'] }} hover:bg-slate-900/75"
            >
                <div class="flex items-center justify-between gap-2 border-b border-white/[0.06] pb-3.5">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-100">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $card['dot'] }}"></span>
                        <span>{{ $card['title'] }}</span>
                    </h3>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $card['badge'] }}">
                        {{ $total }}
                    </span>
                </div>

                <div class="mt-4 flex-1 space-y-3">
                    @forelse ($preview as $item)
                        <div
                            x-on:click.stop="Livewire.dispatch('open-media-detail', { mediaItemId: {{ $item['media_item_id'] }} })"
                            class="flex min-w-0 cursor-pointer items-center gap-3 rounded-xl border border-white/[0.05] bg-slate-950/45 p-2.5 transition {{ $card['itemHover'] }} hover:bg-slate-900/80"
                        >
                            @if ($item['poster'])
                                <img
                                    src="{{ $item['poster'] }}"
                                    alt="{{ $item['title'] }}"
                                    loading="lazy"
                                    class="h-14 w-10 shrink-0 rounded-lg object-cover ring-1 ring-white/10"
                                >
                            @else
                                <div class="flex h-14 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-800 text-[10px] text-slate-500">N/A</div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-white">{{ $item['title'] }}</p>
                                <p class="truncate text-xs text-slate-400">{{ $item['subtitle'] }}</p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $card['badge'] }}">
                                    {{ $item['countdown'] }}
                                </span>
                                <time class="text-[11px] text-slate-500">{{ $item['date_label'] }}</time>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-center gap-3 rounded-xl border border-dashed border-white/[0.08] bg-slate-950/30 px-4 py-6 text-slate-400">
                            <svg class="h-5 w-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <p class="text-xs">{{ $card['empty'] }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($total > 0)
                    <div class="mt-4 flex items-center justify-between border-t border-white/[0.05] pt-3 text-xs">
                        @if ($remaining > 0)
                            <span class="font-semibold text-sky-300">+{{ $remaining }} {{ $remaining === 1 ? 'novedad más' : 'novedades más' }}</span>
                        @else
                            <span class="text-slate-500">{{ $total }} {{ $total === 1 ? 'novedad' : 'novedades' }}</span>
                        @endif
                        <span class="font-medium text-slate-400 transition group-hover:text-white">Ver todas →</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Modal con todas las novedades de la carta seleccionada --}}
    @if ($modalConfig !== null)
        @php
            $accentBadge = match ($modalConfig['accent']) {
                'sky' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
                'violet' => 'bg-violet-500/15 text-violet-300 ring-violet-500/30',
                default => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
            };
            $accentDot = match ($modalConfig['accent']) {
                'sky' => 'bg-sky-400',
                'violet' => 'bg-violet-400',
                default => 'bg-emerald-400',
            };
            $accentHover = match ($modalConfig['accent']) {
                'sky' => 'hover:border-sky-400/35',
                'violet' => 'hover:border-violet-400/35',
                default => 'hover:border-emerald-400/35',
            };
        @endphp

        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-2 backdrop-blur-md sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $modalConfig['title'] }}"
            wire:click.self="closeModal"
        >
            <div class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-[#0b1121] shadow-2xl shadow-black/70">
                <div class="flex items-center justify-between gap-4 border-b border-white/[0.08] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2.5 w-2.5 rounded-full {{ $accentDot }}"></span>
                        <h3 class="text-base font-bold text-white sm:text-lg">{{ $modalConfig['title'] }}</h3>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $accentBadge }}">
                            {{ count($modalConfig['items']) }}
                        </span>
                    </div>

                    <button
                        type="button"
                        wire:click="closeModal"
                        class="flex h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-white/[0.05] text-sm text-slate-300 transition hover:bg-white/15 hover:text-white"
                        aria-label="Cerrar listado"
                    >✕</button>
                </div>

                <div class="flex-1 space-y-2.5 overflow-y-auto px-5 py-4 sm:px-6">
                    @forelse ($modalConfig['items'] as $item)
                        <div
                            x-on:click="$wire.closeModal(); Livewire.dispatch('open-media-detail', { mediaItemId: {{ $item['media_item_id'] }} })"
                            class="flex cursor-pointer items-center gap-3.5 rounded-xl border border-white/[0.06] bg-slate-900/60 p-3 transition {{ $accentHover }} hover:bg-slate-900"
                        >
                            @if ($item['poster'])
                                <img
                                    src="{{ $item['poster'] }}"
                                    alt="{{ $item['title'] }}"
                                    loading="lazy"
                                    class="h-14 w-10 shrink-0 rounded-lg object-cover ring-1 ring-white/10"
                                >
                            @else
                                <div class="flex h-14 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-800 text-[10px] text-slate-500">N/A</div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-white">{{ $item['title'] }}</p>
                                <p class="truncate text-xs text-slate-400">{{ $item['subtitle'] }}</p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $accentBadge }}">
                                    {{ $item['countdown'] }}
                                </span>
                                <time class="text-[11px] text-slate-500">{{ $item['date_label'] }}</time>
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-400">{{ $modalConfig['empty'] }}</p>
                    @endforelse
                </div>

                <div class="flex justify-end border-t border-white/[0.07] bg-slate-950/60 px-5 py-3 sm:px-6">
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="rounded-xl bg-white/[0.07] px-4 py-2 text-xs font-semibold text-slate-200 ring-1 ring-white/10 transition hover:bg-white/[0.14]"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>
