<x-layouts.app title="Términos de Uso · Frickend">
    <article class="mx-auto max-w-4xl space-y-8">
        <header class="glass-panel p-6 sm:p-8 space-y-3">
            <span class="inline-flex items-center rounded-full border border-violet-400/30 bg-violet-500/10 px-3 py-1 text-xs font-semibold text-violet-300">
                Documento legal
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Términos de Uso
            </h1>
            <p class="text-sm text-slate-400">
                Última actualización: {{ now()->format('d/m/Y') }}. Al crear una cuenta o utilizar Frickend,
                aceptas las siguientes condiciones de uso del servicio.
            </p>
        </header>

        <div class="glass-panel divide-y divide-white/[0.06] p-6 sm:p-8 space-y-6 text-sm leading-relaxed text-slate-300">
            <section class="space-y-2.5">
                <h2 class="text-base font-bold text-white">1. Naturaleza del servicio</h2>
                <p>
                    Frickend es una aplicación web (PWA) gratuita de catalogación y seguimiento personal para
                    organizar películas, series de televisión y videojuegos.
                    <strong>Frickend no aloja, distribuye ni ofrece reproducción o descarga de películas, series ni videojuegos</strong>;
                    su función es exclusivamente informativa y de registro personal.
                </p>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">2. Cuenta de usuario y responsabilidad</h2>
                <ul class="list-disc space-y-1.5 pl-5 text-slate-300">
                    <li>Eres responsable de mantener la confidencialidad de tus credenciales de acceso y de la actividad realizada desde tu cuenta.</li>
                    <li>Debes proporcionar una dirección de correo válida y una contraseña segura (mínimo 8 caracteres combinando letras y números).</li>
                    <li>Puedes cerrar o eliminar tu cuenta permanentemente en cualquier momento desde la configuración de tu perfil.</li>
                </ul>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">3. Uso aceptable y límites de tráfico</h2>
                <p>
                    Para garantizar la estabilidad de la plataforma y respetar las cuotas de las APIs externas,
                    no está permitido utilizar bots, scrapers automatizados ni realizar peticiones masivas abusivas.
                    Frickend aplica mecanismos automáticos de limitación de tasa (<code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">Rate Limiting</code>)
                    en autenticación, búsquedas y calibración.
                </p>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">4. Propiedad intelectual y atribución de terceros</h2>
                <p>
                    Todos los títulos, descripciones, fechas de estreno, calificaciones externas y material gráfico
                    (pósteres y fondos) pertenecen a sus respectivos titulares de derechos y se muestran mediante
                    acceso autorizado a las APIs de:
                </p>
                <ul class="list-disc space-y-1.5 pl-5 text-slate-300">
                    <li><strong class="text-white">TMDB:</strong> <em>This product uses the TMDB API but is not endorsed or certified by TMDB.</em></li>
                    <li><strong class="text-white">IGDB:</strong> información y carátulas de videojuegos.</li>
                    <li><strong class="text-white">JustWatch:</strong> disponibilidad en servicios de streaming.</li>
                </ul>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">5. Disponibilidad y exclusión de garantías</h2>
                <p>
                    El servicio se proporciona «tal cual» y «según disponibilidad». Dado que las fechas de estreno,
                    temporadas y disponibilidad de plataformas dependen de fuentes externas, Frickend no garantiza
                    la exactitud absoluta ni la disponibilidad ininterrumpida de los datos en todo momento.
                </p>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <a href="{{ route('dashboard') }}" class="font-semibold text-sky-300 transition hover:text-sky-200">← Volver al inicio</a>
            <a href="{{ route('legal.privacy') }}" class="font-semibold text-slate-300 transition hover:text-white">Leer Política de Privacidad →</a>
        </div>
    </article>
</x-layouts.app>
