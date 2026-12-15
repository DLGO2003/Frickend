# ARQUITECTURA Y ESQUEMA DE BASE DE DATOS (MySQL 8 + Laravel 12)

## 1. Reglas de Arquitectura y Seguridad

- **Patrón:** Monolito modular en Laravel 12 con Livewire 3, Alpine.js, Tailwind CSS v4 y MySQL 8.
- **Estrategia de Catálogo (Lazy Caching):** Las APIs externas (**TMDB** para cine/series e **IGDB** para videojuegos) se consultan en vivo mediante `Http::pool` con caché temporal de búsquedas (60 s), populares del Modo Ráfaga (20 min) y vistas previas de fichas (30 min). `storeFromSearchResult()` utiliza `firstOrCreate()` para no sobrescribir metadatos ya sincronizados ni re-encolar jobs innecesariamente.
- **Autenticación, Aislamiento y Políticas:**
  - Rutas públicas: `/` (portada plana para invitados; Dashboard completo bajo `@auth`), `/credits`, `/privacy-policy` y `/terms`.
  - Rutas de invitados (`guest`): `/login`, `/register` (con redirección desde `/registro`).
  - Rutas protegidas (`auth`, `Auth::id()` estricto sin fallbacks): `/buscar`, `/biblioteca`, `/rafaga`, `/listas`, `/listas/{list}`, `/perfil` y `POST /logout`.
  - **Policies registradas en `AppServiceProvider`:** `UserMediaTrackingPolicy` (aislamiento estricto por `user_id`) y `CustomListPolicy` (acceso/edición solo a propietario o colaboradores con `status = 'accepted'` y rol `editor`).
  - **Rate Limiting:** activo en `LoginForm` (5/min), `RegisterForm` (5/h por IP), `UnifiedSearch` (30/min), `BurstMode` (15 recargas/min, 60 decisiones/min) y saliente en `IgdbService` (≤ 3 req/s + manejo de `429` y renovación de token ante `401`).
- **Hardening de Producción y PWA:**
  - `bootstrap/app.php`: `$middleware->trustProxies(at: '*')` para HTTPS, cookies seguras y firmas de `/livewire/update` detrás de proxies inversos/Cloudflare, además del middleware `SetUserTimezone` con cookie no cifrada `frickend_tz`.
  - `public/service-worker.js`: cachea únicamente assets estáticos (`/build/`, `/icons/`, `/manifest.json`, CSS/JS/fuentes/imágenes) y excluye explícitamente métodos no-`GET`, navegaciones HTML dinámicas, `/livewire/*` y rutas de autenticación para evitar errores `419 Page Expired`.
  - `AppServiceProvider`: `Model::preventLazyLoading(! $this->app->isProduction())` activo en desarrollo y pruebas para prevenir consultas N+1.

---

## 2. Servicios, Jobs y Tareas Programadas

- **`App\Services\Catalog\Tmdb\TmdbService`:** Cliente HTTP para películas, series, temporadas, episodios y portadas. Usa `append_to_response=watch/providers` en `movieDetails()` y `tvDetails()` para obtener detalles y streaming en **1 sola llamada HTTP** (soporta `TMDB_READ_TOKEN`, `TMDB_BEARER_TOKEN` y `TMDB_API_KEY`).
- **`App\Services\Catalog\Igdb\IgdbService` y `TwitchTokenService`:** Cliente Apicalypse v4 con token OAuth 2.0 cacheado, control de tasa saliente (`RateLimiter` + `Sleep` ≤ 3 req/s), reintentos ante errores de red/5xx/429 y renovación automática ante `401`.
- **`App\Services\Catalog\CatalogSyncService`:** Orquestador de búsqueda unificada con ranking por relevancia, persistencia lazy, sincronización de metadatos (con `extractColor: false` opcional en aperturas interactivas) y descarga concurrente de temporadas con escritura en bloque (`Episode::upsert`).
- **`App\Services\Tracking\TrackingService` y `ProgressCalculator`:** Transacciones ACID con bloqueo pesimista (`lockForUpdate`), escrituras en bloque (`UserEpisodeWatch::insertOrIgnore`), invalidación de caché de estadísticas/radar y disparo de notificaciones Co-op.
- **`App\Services\Lists\CoopProgressService` y `App\Actions\Tracking\PropagateCoopProgressAction`:**
  - Calcula en consultas agrupadas (sin N+1) el **progreso colectivo por consenso** (*visto por todos* vs *visto por al menos uno*) y las calificaciones independientes por integrante en listas Co-op.
  - Envía alertas a `user_notifications` (invitaciones con confirmación, respuestas, avances de progreso y cambios de títulos/orden) sin sobrescribir el seguimiento personal de otros usuarios.
- **`App\Services\Stats\StatsService`:** Estadísticas de Tiempo de Vida y Radar Semanal en 3 categorías, cacheados por versión de usuario, versión de catálogo, fecha y zona horaria.
- **`App\Services\Media\DominantColorService`:** Extracción del color dominante en servidor (GD, timeout 3 s) para jobs en segundo plano, complementado en cliente con `<canvas>`.
- **Jobs idempotentes (`ShouldBeUnique`) y Scheduler (`routes/console.php`):**
  - `SyncMediaMetadataJob`, `SyncTvSeasonsJob` y `RefreshMediaItemJob` implementan `ShouldBeUnique` por `mediaItemId`.
  - `03:30`: `media:refresh-stale --limit=50` (refresca títulos sin sincronizar o con > 90 días, priorizando activos con despacho escalonado).
  - `04:00`: `catalog:sync --type=tv --with-seasons --returning-only` (detecta nuevas temporadas/episodios y recalcula progreso).
  - `04:30`: `media:prune-orphans --days=180` (elimina medios huérfanos sin seguimientos ni referencias en listas).

---

## 3. Componentes Livewire Principales

- **Dashboard:** `DashboardHero` (carrusel acotado a los últimos 25 títulos + KPIs), `ContinueWatching` (fila horizontal con flechas laterales y `ROW_NUMBER()` en 1 consulta SQL), `WeeklyRadar` (carga `lazy` con esqueleto, 3 cartas + modal completo).
- **Biblioteca y Series:** `LibraryIndex` (3 pilares, filtros/géneros/ordenamiento y paginación 100 % en SQL), `SeriesChecklistModal` (apertura instantánea, contadores agregados en SQL y carga solo de la temporada expandida).
- **Catálogo y Descubrimiento:** `UnifiedSearch` (con Rate Limiting), `BurstMode` (cartas de tamaño fijo, paginación y Rate Limiting), `MediaDetailModal` (apertura instantánea con esqueleto, caché de vistas previas y desplegable compacto con buscador para Listas).
- **Listas, Notificaciones y Cuenta:** `ListsIndex`, `ListsDetail`, `NotificationBell` (campana en navbar con invitaciones y actividad Co-op), `LoginForm`, `RegisterForm`, `AccountSettings`.

---

## 4. Esquema de Base de Datos (11 Tablas de Dominio)

```sql
-- 1. CATÁLOGO CENTRAL UNIFICADO
CREATE TABLE media_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('movie', 'tv', 'game') NOT NULL,
    external_id VARCHAR(64) NOT NULL,
    title VARCHAR(255) NOT NULL,
    release_year SMALLINT UNSIGNED NULL,
    release_date DATE NULL,
    poster_path VARCHAR(500) NULL,
    backdrop_path VARCHAR(500) NULL,
    dominant_color CHAR(7) DEFAULT '#1e293b',
    total_runtime_min INT UNSIGNED NULL,
    aired_episodes_count INT UNSIGNED DEFAULT 0,
    series_status VARCHAR(50) NULL,
    metadata JSON NULL,
    last_synced_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_media_source (type, external_id),
    INDEX idx_release_year (release_year),
    INDEX idx_release_date (release_date),
    INDEX media_items_type_release_date_idx (type, release_date),
    INDEX media_items_series_status_idx (series_status),
    INDEX media_items_title_idx (title)
);

-- 2. GÉNEROS NORMALIZADOS Y RELACIÓN N:M
CREATE TABLE genres (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE genre_media_item (
    genre_id BIGINT UNSIGNED NOT NULL,
    media_item_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (genre_id, media_item_id),
    INDEX genre_media_item_media_genre_idx (media_item_id, genre_id),
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE
);

-- 3. TEMPORADAS (Exclusivo para type = 'tv')
CREATE TABLE seasons (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    media_item_id BIGINT UNSIGNED NOT NULL,
    season_number SMALLINT NOT NULL DEFAULT 0, -- 0 = Especiales (excluido del %)
    name VARCHAR(255) NULL,
    episode_count SMALLINT DEFAULT 0,
    air_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE,
    UNIQUE KEY uk_season (media_item_id, season_number),
    INDEX seasons_number_air_date_idx (season_number, air_date),
    INDEX seasons_air_date_idx (air_date)
);

-- 4. EPISODIOS (Exclusivo para type = 'tv')
CREATE TABLE episodes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    media_item_id BIGINT UNSIGNED NOT NULL,
    season_id BIGINT UNSIGNED NOT NULL,
    season_number SMALLINT NOT NULL,
    episode_number SMALLINT NOT NULL,
    title VARCHAR(255) NULL,
    air_date DATE NULL,
    runtime_min SMALLINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE,
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
    UNIQUE KEY uk_episode (season_id, episode_number),
    INDEX episodes_media_season_episode_idx (media_item_id, season_number, episode_number),
    INDEX episodes_season_air_date_idx (season_number, air_date),
    INDEX episodes_air_date_idx (air_date)
);

-- 5. SEGUIMIENTO Y PROGRESO DEL USUARIO
CREATE TABLE user_media_tracking (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    media_item_id BIGINT UNSIGNED NOT NULL,
    status ENUM(
        'planned',
        'in_progress',
        'up_to_date',
        'completed',
        'completed_100',
        'paused',
        'dropped',
        'dismissed'
    ) NOT NULL,
    progress_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    current_season SMALLINT DEFAULT 1,
    current_episode SMALLINT DEFAULT 0,
    hours_played DECIMAL(6,1) DEFAULT 0.0,
    minutes_consumed INT UNSIGNED NOT NULL DEFAULT 0,
    platform_used VARCHAR(50) NULL,
    rating TINYINT NULL,
    rewatch_count SMALLINT DEFAULT 0,
    custom_poster_path VARCHAR(500) NULL,
    context_note VARCHAR(500) NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    last_interacted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE,
    UNIQUE KEY uk_user_media (user_id, media_item_id),
    INDEX user_media_tracking_user_status_interacted_idx (user_id, status, last_interacted_at DESC)
);

-- 6. HISTORIAL DE EPISODIOS VISTOS
CREATE TABLE user_episode_watches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    media_item_id BIGINT UNSIGNED NOT NULL,
    episode_id BIGINT UNSIGNED NOT NULL,
    watched_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE,
    FOREIGN KEY (episode_id) REFERENCES episodes(id) ON DELETE CASCADE,
    UNIQUE KEY uk_user_episode (user_id, episode_id),
    INDEX idx_user_series_watches (user_id, media_item_id)
);

-- 7. LISTAS PERSONALIZADAS, SAGAS CRONOLÓGICAS Y LISTAS CO-OP
CREATE TABLE custom_lists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    type ENUM('standard', 'chronological_saga', 'coop') NOT NULL DEFAULT 'standard',
    sync_progress BOOLEAN DEFAULT FALSE,
    is_public BOOLEAN DEFAULT FALSE,
    cover_poster_path VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uk_user_list_name (user_id, name),
    INDEX idx_user_list_type (user_id, type)
);

-- 8. COLABORADORES E INVITACIONES DE LISTAS
CREATE TABLE custom_list_collaborators (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    custom_list_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role ENUM('editor', 'viewer') NOT NULL DEFAULT 'editor',
    status VARCHAR(20) NOT NULL DEFAULT 'accepted', -- pending | accepted
    invited_by BIGINT UNSIGNED NULL,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (custom_list_id) REFERENCES custom_lists(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uk_list_collaborator (custom_list_id, user_id),
    INDEX clc_user_status_idx (user_id, status)
);

-- 9. ÍTEMS DENTRO DE CADA LISTA
CREATE TABLE custom_list_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    custom_list_id BIGINT UNSIGNED NOT NULL,
    media_item_id BIGINT UNSIGNED NOT NULL,
    season_number SMALLINT NULL,
    position INT UNSIGNED NOT NULL DEFAULT 0,
    added_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (custom_list_id) REFERENCES custom_lists(id) ON DELETE CASCADE,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE CASCADE,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY custom_list_items_unique_entry (custom_list_id, media_item_id, season_number),
    INDEX idx_list_position (custom_list_id, position)
);

-- 10. NOTIFICACIONES INTERNAS (CAMPANA DEL NAVBAR)
CREATE TABLE user_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    custom_list_id BIGINT UNSIGNED NULL,
    media_item_id BIGINT UNSIGNED NULL,
    type VARCHAR(40) NOT NULL,
    title VARCHAR(160) NOT NULL,
    body VARCHAR(500) NOT NULL,
    action_url VARCHAR(255) NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (custom_list_id) REFERENCES custom_lists(id) ON DELETE CASCADE,
    FOREIGN KEY (media_item_id) REFERENCES media_items(id) ON DELETE SET NULL,
    INDEX user_notifications_inbox_idx (user_id, read_at, created_at),
    INDEX user_notifications_list_type_idx (custom_list_id, type)
);
```
