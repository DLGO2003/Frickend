@props([
    'title',
    'poster' => null,
    'color' => '#1e293b',
    'meta' => null,
    'badge' => null,
    'badgeClass' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
    'note' => null,
    'mediaId' => null,
    'preview' => null,
])

@php
    $clickable = $mediaId !== null || $preview !== null;
@endphp

{{--
    Tarjeta de póster cinematográfica con Ambient Glow dual (servidor + canvas 1x1).
--}}
<article
    x-data="posterGlow(@js($color))"
    class="group relative flex h-full flex-col rounded-2xl border border-white/[0.08] bg-slate-900/60 p-2.5 shadow-xl shadow-black/30 backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:border-white/[0.16] hover:bg-slate-900/80"
>
    {{-- Ambient Glow --}}
    <div
        class="pointer-events-none absolute -inset-1 -z-10 rounded-3xl opacity-35 blur-2xl transition-opacity duration-500 group-hover:opacity-75"
        :style="'background-color: ' + glow"
        aria-hidden="true"
    ></div>

    <div
        @if ($clickable)
            role="button"
            tabindex="0"
            @if ($mediaId !== null)
                x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ (int) $mediaId }} })"
                x-on:keydown.enter="Livewire.dispatch('open-media-detail', { mediaItemId: {{ (int) $mediaId }} })"
            @else
                x-on:click="Livewire.dispatch('open-media-detail', { preview: @js($preview) })"
                x-on:keydown.enter="Livewire.dispatch('open-media-detail', { preview: @js($preview) })"
            @endif
        @endif
        @class([
            'relative aspect-[2/3] overflow-hidden rounded-xl bg-slate-950 ring-1 ring-white/10',
            'cursor-pointer' => $clickable,
        ])
    >
        @if ($poster)
            <img
                x-ref="img"
                src="{{ $poster }}"
                alt="{{ $title }}"
                loading="lazy"
                crossorigin="anonymous"
                @@load="extract($event)"
                @@error="retryWithoutCors($event)"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.05]"
            >
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-slate-800 to-slate-950 px-3 text-center">
                <span class="text-2xl font-bold text-slate-600">{{ strtoupper(substr($title, 0, 1)) }}</span>
                <span class="text-xs font-medium text-slate-400">{{ $title }}</span>
            </div>
        @endif

        {{-- Viñeta inferior para contraste --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent"></div>

        <canvas x-ref="canvas" width="1" height="1" class="hidden" aria-hidden="true"></canvas>

        @if ($badge)
            <span class="absolute left-2 top-2 rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide ring-1 backdrop-blur-md shadow-sm {{ $badgeClass }}">
                {{ $badge }}
            </span>
        @endif

        @if ($note)
            <div class="absolute inset-x-2 bottom-2 rounded-lg border border-amber-400/30 bg-slate-950/85 px-2.5 py-1.5 text-[11px] leading-snug text-amber-200 shadow-lg backdrop-blur-md">
                <span class="font-semibold text-amber-300">Nota:</span> {{ $note }}
            </div>
        @endif
    </div>

    <div class="mt-3 flex flex-1 flex-col px-0.5">
        <h3
            @if ($clickable)
                @if ($mediaId !== null)
                    x-on:click="Livewire.dispatch('open-media-detail', { mediaItemId: {{ (int) $mediaId }} })"
                @else
                    x-on:click="Livewire.dispatch('open-media-detail', { preview: @js($preview) })"
                @endif
            @endif
            @class([
                'truncate text-sm font-bold tracking-tight text-white',
                'cursor-pointer transition hover:text-sky-300' => $clickable,
            ])
            title="{{ $title }}"
        >{{ $title }}</h3>
        @if ($meta)
            <p class="mt-0.5 truncate text-xs text-slate-400">{{ $meta }}</p>
        @endif
        <div class="mt-auto">
            {{ $slot }}
        </div>
    </div>
</article>
