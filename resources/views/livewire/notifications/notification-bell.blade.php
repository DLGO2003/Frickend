@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\UserNotification> $notifications */
    /** @var array<int, int> $pendingListIds */
    /** @var int $unreadCount */
@endphp

<div
    class="relative"
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    @@keydown.escape.window="open = false"
    wire:poll.30s="refreshNotifications"
>
    <button
        type="button"
        x-on:click="open = !open"
        aria-label="Notificaciones"
        class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/[0.09] bg-slate-900/75 text-slate-300 transition hover:border-sky-400/40 hover:bg-slate-800 hover:text-white"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-h-[18px] min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#0b1224]">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    {{-- Panel desplegable de notificaciones (ancho completo centrado en móvil, anclado a la derecha en escritorio) --}}
    <div
        x-show="open"
        x-transition.opacity
        style="display: none;"
        class="fixed inset-x-3 top-16 z-50 overflow-hidden rounded-2xl border border-white/10 bg-[#0b1224]/95 shadow-2xl shadow-black/70 backdrop-blur-xl md:absolute md:inset-x-auto md:right-0 md:top-full md:mt-2.5 md:w-[360px]"
    >
        <div class="flex items-center justify-between gap-2 border-b border-white/[0.08] px-4 py-3">
            <div class="flex items-center gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-white">Notificaciones</h3>
                @if ($unreadCount > 0)
                    <span class="rounded-full bg-sky-500/20 px-2 py-0.5 text-[10px] font-bold text-sky-300">
                        {{ $unreadCount }} nuevas
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2.5">
                @if ($unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        class="text-[11px] font-medium text-sky-300 transition hover:text-sky-200"
                    >
                        Marcar leídas
                    </button>
                @endif
                <button
                    type="button"
                    x-on:click="open = false"
                    aria-label="Cerrar notificaciones"
                    class="inline-flex h-6 w-6 items-center justify-center rounded-lg text-xs text-slate-400 transition hover:bg-white/10 hover:text-white md:hidden"
                >✕</button>
            </div>
        </div>

        <div class="max-h-[70vh] divide-y divide-white/[0.06] overflow-y-auto md:max-h-96">
            @forelse ($notifications as $notification)
                @php
                    $isPendingInvite = $notification->isInvitation()
                        && $notification->custom_list_id !== null
                        && isset($pendingListIds[$notification->custom_list_id]);
                @endphp

                <div
                    wire:key="notif-{{ $notification->id }}"
                    @class([
                        'px-4 py-3.5 transition',
                        $notification->isUnread() ? 'bg-sky-500/[0.06]' : 'bg-transparent',
                    ])
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold text-white">{{ $notification->title }}</p>
                        @if ($notification->isUnread())
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-sky-400"></span>
                        @endif
                    </div>

                    <p class="mt-1 text-xs leading-relaxed text-slate-300">{{ $notification->body }}</p>

                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10px] text-slate-500">
                            {{ $notification->created_at?->diffForHumans() }}
                        </span>

                        @if ($isPendingInvite)
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    wire:click="acceptInvitation({{ $notification->id }})"
                                    wire:loading.attr="disabled"
                                    class="rounded-lg bg-emerald-500/20 px-2.5 py-1 text-[11px] font-semibold text-emerald-200 ring-1 ring-emerald-400/40 transition hover:bg-emerald-500/30 disabled:opacity-50"
                                >
                                    Aceptar
                                </button>
                                <button
                                    type="button"
                                    wire:click="declineInvitation({{ $notification->id }})"
                                    wire:loading.attr="disabled"
                                    class="rounded-lg bg-rose-500/15 px-2.5 py-1 text-[11px] font-semibold text-rose-200 ring-1 ring-rose-400/35 transition hover:bg-rose-500/25 disabled:opacity-50"
                                >
                                    Rechazar
                                </button>
                            </div>
                        @elseif ($notification->action_url)
                            <a
                                href="{{ $notification->action_url }}"
                                x-on:click="open = false; $wire.markAsRead({{ $notification->id }})"
                                class="text-[11px] font-semibold text-sky-300 transition hover:text-sky-200"
                            >
                                Ver lista →
                            </a>
                        @elseif ($notification->isUnread())
                            <button
                                type="button"
                                wire:click="markAsRead({{ $notification->id }})"
                                class="text-[11px] text-slate-400 transition hover:text-slate-200"
                            >
                                Entendido
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center">
                    <p class="text-xs font-medium text-slate-300">No tienes notificaciones</p>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Aquí verás invitaciones y avances de tus listas compartidas.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
</div>
