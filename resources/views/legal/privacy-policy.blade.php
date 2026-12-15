<x-layouts.app title="Política de Privacidad · Frickend">
    <article class="mx-auto max-w-4xl space-y-8">
        <header class="glass-panel p-6 sm:p-8 space-y-3">
            <span class="inline-flex items-center rounded-full border border-sky-400/30 bg-sky-500/10 px-3 py-1 text-xs font-semibold text-sky-300">
                Documento legal
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Política de Privacidad
            </h1>
            <p class="text-sm text-slate-400">
                Última actualización: {{ now()->format('d/m/Y') }}. Esta política explica qué datos personales
                recopila Frickend, cómo se utilizan y cómo puedes eliminar tu cuenta en cualquier momento.
            </p>
        </header>

        <div class="glass-panel divide-y divide-white/[0.06] p-6 sm:p-8 space-y-6 text-sm leading-relaxed text-slate-300">
            <section class="space-y-2.5">
                <h2 class="text-base font-bold text-white">1. Datos que recopilamos</h2>
                <p>
                    Para ofrecer seguimiento personal multiusuario de películas, series y videojuegos,
                    Frickend almacena únicamente los datos estrictamente necesarios:
                </p>
                <ul class="list-disc space-y-1.5 pl-5 text-slate-300">
                    <li><strong class="text-white">Datos de cuenta:</strong> nombre, correo electrónico y contraseña almacenada de forma cifrada mediante hash unidireccional (<code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">bcrypt</code>).</li>
                    <li><strong class="text-white">Actividad en tu biblioteca:</strong> títulos seguidos, estados (en progreso, vistos, jugados, lista de deseos), episodios marcados, calificaciones personales, notas de retorno y listas o sagas creadas.</li>
                    <li><strong class="text-white">Datos técnicos mínimos:</strong> dirección IP temporal en memoria/caché exclusivamente para protección contra fuerza bruta y control de abuso (<code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">RateLimiter</code>).</li>
                </ul>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">2. Cookies y almacenamiento local</h2>
                <p>
                    Frickend utiliza únicamente cookies técnicas esenciales y <strong>no utiliza cookies publicitarias ni rastreadores de terceros</strong>:
                </p>
                <ul class="list-disc space-y-1.5 pl-5 text-slate-300">
                    <li><strong class="text-white">Cookie de sesión y protección CSRF:</strong> mantiene tu sesión iniciada de forma segura (<code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">HttpOnly</code> y <code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">SameSite</code>).</li>
                    <li><strong class="text-white">Cookie de zona horaria (<code class="rounded bg-slate-800 px-1.5 py-0.5 text-xs">frickend_tz</code>):</strong> detecta tu zona horaria del navegador para calcular con exactitud cuántos días faltan para cada estreno en tu Radar Semanal.</li>
                    <li><strong class="text-white">Caché PWA:</strong> el Service Worker guarda únicamente archivos estáticos (hojas de estilo, scripts e iconos) para acelerar la carga de la aplicación.</li>
                </ul>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">3. Metadatos y servicios de terceros</h2>
                <p>
                    Las fichas, sinopsis, fechas de estreno, géneros y portadas que se muestran en Frickend tienen
                    fines estrictamente informativos y de organización personal, y se obtienen a través de APIs oficiales
                    de terceros:
                </p>
                <ul class="list-disc space-y-1.5 pl-5 text-slate-300">
                    <li><strong class="text-white">The Movie Database (TMDB):</strong> metadatos y carátulas de películas y series. Este producto utiliza la API de TMDB, pero no está avalado ni certificado por TMDB.</li>
                    <li><strong class="text-white">IGDB (Twitch Interactive, Inc.):</strong> metadatos y carátulas de videojuegos.</li>
                    <li><strong class="text-white">JustWatch:</strong> información de disponibilidad en plataformas de streaming.</li>
                </ul>
                <p class="text-slate-400">
                    Frickend nunca comparte tu correo electrónico, contraseña ni historial privado con dichos proveedores.
                </p>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">4. Aislamiento, privacidad de listas y seguridad</h2>
                <p>
                    Tu biblioteca, progreso, notas de retorno y calificaciones son privados por defecto y solo son
                    accesibles con tu sesión autenticada. Únicamente las listas que marques explícitamente como
                    <em>públicas</em> o en las que invites colaboradores serán visibles para otros usuarios.
                </p>
            </section>

            <section class="pt-6 space-y-2.5">
                <h2 class="text-base font-bold text-white">5. Tus derechos y eliminación de cuenta</h2>
                <p>
                    Puedes consultar, modificar tu nombre, correo o contraseña y <strong>eliminar definitivamente tu cuenta</strong>
                    en cualquier momento desde la sección
                    @auth
                        <a href="{{ route('profile') }}" class="font-semibold text-sky-300 hover:text-sky-200">Mi perfil</a>.
                    @else
                        <span class="font-semibold text-white">Mi perfil</span> (una vez iniciada la sesión).
                    @endauth
                    Al eliminar tu cuenta, se borran en cascada todos tus seguimientos, episodios marcados, notas y listas propias de nuestra base de datos.
                </p>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <a href="{{ route('dashboard') }}" class="font-semibold text-sky-300 transition hover:text-sky-200">← Volver al inicio</a>
            <a href="{{ route('legal.terms') }}" class="font-semibold text-slate-300 transition hover:text-white">Leer Términos de Uso →</a>
        </div>
    </article>
</x-layouts.app>
