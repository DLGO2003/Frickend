/**
 * Comportamiento de cliente de Frickend.
 *
 * Alpine.js viene incluido con Livewire 3: aquí solo registramos los
 * componentes globales. Se ejecuta en el evento `alpine:init`, antes de que
 * Alpine compile las plantillas.
 */

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;
    /**
     * Ambient Glow con extracción de color en el navegador:
     * dibuja la imagen en un canvas de 1x1 píxel (@load) y usa el píxel
     * resultante como color del resplandor. Si el canvas queda "tainted"
     * (sin cabeceras CORS en la imagen), se conserva el color del servidor.
     */
    Alpine.data('posterGlow', (serverColor = '#1e293b') => ({
        glow: serverColor,

        extract(event) {
            const img = event.target;

            try {
                const canvas = this.$refs.canvas;
                const context = canvas.getContext('2d', { willReadFrequently: true });

                context.drawImage(img, 0, 0, 1, 1);

                const [r, g, b] = context.getImageData(0, 0, 1, 1).data;
                const hex = '#' + [r, g, b]
                    .map((channel) => channel.toString(16).padStart(2, '0'))
                    .join('');

                // Ignora píxeles negros puros (imagen ilegible).
                if (hex !== '#000000') {
                    this.glow = hex;
                }
            } catch (error) {
                // Canvas tainted por CORS: color del servidor ya pintado.
            }
        },

        /**
         * Si la imagen falla con crossorigin="anonymous" (proveedor sin
         * cabeceras CORS), se reintenta sin él para no perder la imagen.
         */
        retryWithoutCors(event) {
            const img = event.target;

            if (img.hasAttribute('crossorigin')) {
                img.removeAttribute('crossorigin');

                const source = img.getAttribute('src') ?? '';
                const separator = source.includes('?') ? '&' : '?';

                img.setAttribute('src', source + separator + 'retry=1');
            }
        },
    }));

    /**
     * Pila de notificaciones flotantes para el evento Livewire `toast`.
     */
    Alpine.data('toastStack', () => ({
        toasts: [],

        push(detail) {
            const message = detail?.message ?? detail?.[0] ?? '';
            const type = detail?.type ?? detail?.[1] ?? 'success';

            if (!message) {
                return;
            }

            const id = Date.now() + Math.random();

            this.toasts.push({ id, message, type });

            setTimeout(() => {
                this.toasts = this.toasts.filter((toast) => toast.id !== id);
            }, 3500);
        },
    }));
});

/*
 * Detección automática de zona horaria del navegador (cookie `frickend_tz`).
 */
(() => {
    try {
        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;

        if (!tz) {
            return;
        }

        const encoded = encodeURIComponent(tz);
        const match = document.cookie.match(/(?:^|;\s*)frickend_tz=([^;]+)/);
        const current = match ? match[1] : null;

        if (current !== encoded) {
            document.cookie = `frickend_tz=${encoded}; path=/; max-age=31536000; SameSite=Lax`;

            // En la primera carga sin cookie previa, recarga una única vez para
            // que el servidor renderice el Radar con la hora local exacta.
            if (!sessionStorage.getItem('frickend_tz_synced')) {
                sessionStorage.setItem('frickend_tz_synced', '1');
                window.location.reload();
            }
        }
    } catch {
        // Navegador sin Intl API: se mantiene el fallback de servidor.
    }
})();

/*
 * PWA: registro del Service Worker (Fase 5).
 */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // Sin HTTPS o localhost el registro se ignora silenciosamente.
        });
    });
}
