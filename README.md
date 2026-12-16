# Frickend

**Frickend** es una aplicación web instalable (PWA) construida con **Laravel 12**, **Livewire 3**, **Alpine.js**, **Tailwind CSS v4** y **MySQL 8** para llevar el seguimiento unificado en tiempo real de tus **películas**, **series de TV** y **videojuegos**.

---

## Funcionalidades principales

- **Tres pilares unificados (Biblioteca `/biblioteca`):**
  - **Películas:** marcar como *Vistas* o guardar en *Lista de deseos*.
  - **Series:** marcar como *En progreso*, *Vistas* o *Lista de deseos*, con **checklist interactivo por temporadas completas y capítulos individuales** (con fecha de emisión `dd/mm/aaaa` y duración), botón **↻ Actualizar** para comprobar nuevas temporadas en TMDB y avance rápido `+1 Ep`.
  - **Videojuegos:** marcar como *Jugando*, *Jugados* o *Lista de deseos*, con control de porcentaje y horas jugadas.
  - Filtros por estado, **filtro por género normalizado en SQL**, **ordenamiento** (recientes, mejor calificados, año, progreso, A–Z), buscador local y **paginación directa en MySQL**.
- **Dashboard cinematográfico (`/`):**
  - **Carrusel de biblioteca:** banner de altura fija con tus títulos recientes, *Ambient Glow* extraído de la carátula, efecto hover de selección y pausa automática al pasar el cursor.
  - **Estadísticas en tiempo real:** horas invertidas por tipo de medio y contadores por estado (cacheados por usuario con invalidación inmediata).
  - **Continuar viendo / jugando:** fila horizontal única con desplazamiento suave mediante flechas laterales (`←` / `→`) y acciones rápidas de 1 clic (*Optimistic UI*).
  - **Radar Semanal en 3 cartas (carga diferida `lazy`):** *Series (capítulos y temporadas)*, *Películas (próximos estrenos)* y *Videojuegos (próximos estrenos)*. Se adapta automáticamente a la **zona horaria del navegador** del usuario, muestra hasta 3 alertas por carta y abre un modal con el listado completo al hacer clic en la carta.
- **Modales rápidos con apertura instantánea (0 ms):**
  - **Modal global de detalles:** abre al instante con esqueleto en Alpine mientras hidrata géneros, sinopsis, calificación personal (`1–10`), nota de retorno, cambio rápido de estado y un **selector desplegable compacto con buscador para agregar o quitar el título de tus listas** (además de acceso directo al checklist en series, incluso desde `/buscar`).
  - **Checklist de series:** carga bajo demanda únicamente los episodios de la temporada expandida con contadores agregados en SQL.
- **Listas, Sagas Cronológicas y Listas Compartidas Co-op (`/listas`) + Campana de Notificaciones:**
  - **Campana en el navbar:** muestra invitaciones pendientes a listas compartidas (con botones **Aceptar** / **Rechazar**) y avisos en tiempo real cuando otro integrante actualiza progreso, añade/quita títulos o cambia el orden.
  - **Confirmación obligatoria:** al crear una lista compartida se envía una invitación; si el invitado rechaza y no quedan colaboradores, la lista compartida se cancela automáticamente.
  - **Progreso por consenso grupal:** cada integrante marca su propio avance y conserva su **calificación independiente** (`1–10`). Un título o capítulo solo figura como completado por el grupo cuando **todos** los participantes lo marcaron como visto, mostrando una **barra de progreso dual** (*verde* = visto por todos, *celeste* = visto por al menos uno) y el detalle por persona.
  - **Orden compartido:** cualquier participante aceptado puede reordenar los títulos (`↑` / `↓`) en sagas y listas compartidas.
- **Buscador unificado (`/buscar`) con Lazy Caching:**
  - Consulta concurrente contra **TMDB** (películas y series) e **IGDB** (videojuegos, hasta 50 resultados por consulta), con filtro por tipo, ranking por relevancia, caché temporal, paginación, selector de portadas alternativas y protección con *Rate Limiting*.
- **Modo Ráfaga (`/rafaga`):** calibración rápida de títulos populares con cartas de tamaño uniforme usando el teclado (`←` descartar · `↑` guardar · `→` completado) y paginación automática de mazos cacheados.
- **Autenticación, seguridad y cumplimiento legal:**
  - Vista pública informativa para invitados (`/`); rutas privadas protegidas con `auth` (`/buscar`, `/biblioteca`, `/rafaga`, `/listas`, `/perfil`) y `Policies` estrictas por usuario.
  - Registro (`/register`), inicio de sesión (`/login`), cierre de sesión (`/logout`) y gestión de cuenta (`/perfil`: perfil, contraseña segura y eliminación definitiva), con protección contra fuerza bruta (`RateLimiter`).
  - Páginas públicas de **Créditos** (`/credits` con atribución a TMDB, IGDB y JustWatch), **Política de Privacidad** (`/privacy-policy`) y **Términos de Uso** (`/terms`).
- **Diseño 100% responsive y PWA segura para producción:**
  - Jerarquía visual Dark Mode por capas de elevación, `trustProxies` para entornos HTTPS / reverse proxy y Service Worker que cachea únicamente assets estáticos (excluyendo rutas dinámicas, autenticación y `/livewire/*`).

---

## Stack tecnológico

- **Backend:** PHP 8.4+, Laravel 12, MySQL 8 (SQLite en memoria para pruebas).
- **Frontend:** Livewire 3, Alpine.js, Tailwind CSS v4, Vite 7.
- **Integraciones externas:**
  - [TMDB API](https://www.themoviedb.org/documentation/api) (películas, series, temporadas, episodios, proveedores vía `append_to_response` y portadas).
  - [IGDB API](https://api-docs.igdb.com/) vía OAuth 2.0 de Twitch (videojuegos, con control de tasa saliente ≤ 3 req/s).

---

## Instalación y configuración local

1. **Instalar dependencias:**
   ```bash
   composer install
   npm install
   ```

2. **Configurar variables de entorno:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configura en `.env` tu base de datos y tus credenciales de proveedores externos (`TMDB_READ_TOKEN` / `TMDB_BEARER_TOKEN` o `TMDB_API_KEY`, `IGDB_CLIENT_ID` e `IGDB_CLIENT_SECRET`).

3. **Ejecutar migraciones:**
   ```bash
   php artisan migrate
   ```

4. **Compilar assets y levantar el servidor:**
   ```bash
   npm run build
   # O en modo desarrollo:
   composer run dev
   ```

---

## Comandos útiles y mantenimiento programado

- **Refrescar títulos obsoletos (> 90 días, cumpliendo frescura < 6 meses de TMDB/IGDB):**
  ```bash
  php artisan media:refresh-stale --limit=50
  ```
- **Sincronizar carátulas, metadatos y temporadas del catálogo local:**
  ```bash
  php artisan catalog:sync
  php artisan catalog:sync --type=tv --with-seasons --returning-only
  php artisan catalog:sync --type=game
  ```
- **Limpiar medios huérfanos sin seguimiento tras 180 días:**
  ```bash
  php artisan media:prune-orphans --days=180
  ```
- **Ejecutar la suite de pruebas:**
  ```bash
  php artisan test
  ```

En producción, configura un cron ejecutando `php artisan schedule:run` cada minuto y un worker de cola (`php artisan queue:work`) para procesar las tareas diarias programadas en `routes/console.php`.

---

## Arquitectura

La documentación técnica del esquema de base de datos, servicios, políticas y hardening de producción está disponible en [ARCHITECTURE.md](ARCHITECTURE.md).
