{{--
    Notificaciones flotantes: escuchan el evento Livewire `toast`
    ({ message, type: success|error }) y se auto-descartan.
--}}
<div
    x-data="toastStack()"
    x-on:toast.window="push($event.detail)"
    class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4"
    role="status"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            class="pointer-events-auto w-full max-w-sm rounded-xl px-4 py-3 text-sm shadow-xl ring-1 backdrop-blur"
            :class="toast.type === 'error'
                ? 'bg-rose-950/90 text-rose-100 ring-rose-500/40'
                : 'bg-emerald-950/90 text-emerald-100 ring-emerald-500/40'"
            x-text="toast.message"
            x-transition.opacity
        ></div>
    </template>
</div>
