<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de demostración para desarrollar la UI en local (Fase 2.5).
 *
 * Principios:
 *  - Idempotente: usa updateOrCreate/firstOrCreate sobre las claves únicas,
 *    de modo que `php artisan db:seed` puede repetirse sin duplicar nada.
 *  - Fechas relativas: los episodios "en emisión" y los estrenos planificados
 *    se generan respecto a hoy; el Radar Semanal y la fila "Continuar"
 *    siempre tendrán datos frescos se siembre cuando se siembre.
 *  - Catálogo real (títulos, estrenos, duraciones, géneros, plataformas).
 *    Los pósters usan placehold.co con el color dominante de cada título
 *    para probar el Ambient Glow sin necesidad de claves de TMDB/IGDB.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $daniel = $this->upsertUser('Daniel Ortega', 'daniel@frickend.test');
        $ana = $this->upsertUser('Ana Ruiz', 'ana@frickend.test');

        $movies = $this->seedMovies();
        $series = $this->seedSeries();
        $games = $this->seedGames();

        $this->seedDanielTracking($daniel, $movies, $series, $games);
        $this->seedAnaTracking($ana, $movies, $series, $games);
        $this->seedDiscoveryItems();
    }

    // ──────────────────────────────────────────────────────────────
    // Catálogo.
    // ──────────────────────────────────────────────────────────────

    /**
     * @return array<string, MediaItem>
     */
    private function seedMovies(): array
    {
        $movies = [];

        $movies['dune2'] = $this->upsertMedia(MediaType::Movie, '693134', [
            'title' => 'Dune: Part Two',
            'release_year' => 2024,
            'release_date' => '2024-02-27',
            'poster_path' => $this->placeholderPoster('Dune Part Two', '#b45309'),
            'backdrop_path' => $this->placeholderBackdrop('Dune Part Two', '#b45309'),
            'dominant_color' => '#b45309',
            'total_runtime_min' => 167,
            'metadata' => [
                'genres' => ['Ciencia ficción', 'Aventura'],
                'providers' => ['flatrate' => ['Max', 'Movistar Plus+']],
                'overview' => 'Paul Atreides se une a los fremen para vengar la destrucción de su familia.',
            ],
        ]);

        $movies['bladeRunner'] = $this->upsertMedia(MediaType::Movie, '335984', [
            'title' => 'Blade Runner 2049',
            'release_year' => 2017,
            'release_date' => '2017-10-04',
            'poster_path' => $this->placeholderPoster('Blade Runner 2049', '#0e7490'),
            'backdrop_path' => $this->placeholderBackdrop('Blade Runner 2049', '#0e7490'),
            'dominant_color' => '#0e7490',
            'total_runtime_min' => 164,
            'metadata' => [
                'genres' => ['Ciencia ficción', 'Thriller'],
                'providers' => ['flatrate' => ['Filmin']],
                'overview' => 'Un blade runner desentierra un secreto capaz de sumir a la sociedad en el caos.',
            ],
        ]);

        $movies['interstellar'] = $this->upsertMedia(MediaType::Movie, '157336', [
            'title' => 'Interstellar',
            'release_year' => 2014,
            'release_date' => '2014-11-05',
            'poster_path' => $this->placeholderPoster('Interstellar', '#1d4ed8'),
            'backdrop_path' => $this->placeholderBackdrop('Interstellar', '#1d4ed8'),
            'dominant_color' => '#1d4ed8',
            'total_runtime_min' => 169,
            'metadata' => [
                'genres' => ['Ciencia ficción', 'Drama'],
                'providers' => ['flatrate' => ['SkyShowtime']],
                'overview' => 'Exploradores atraviesan un agujero de gusano en busca de un nuevo hogar para la humanidad.',
            ],
        ]);

        $movies['spiderVerse'] = $this->upsertMedia(MediaType::Movie, '569094', [
            'title' => 'Spider-Man: Across the Spider-Verse',
            'release_year' => 2023,
            'release_date' => '2023-05-31',
            'poster_path' => $this->placeholderPoster('Spider-Verse', '#7c3aed'),
            'backdrop_path' => $this->placeholderBackdrop('Spider-Verse', '#7c3aed'),
            'dominant_color' => '#7c3aed',
            'total_runtime_min' => 140,
            'metadata' => [
                'genres' => ['Animación', 'Acción'],
                'providers' => ['flatrate' => ['Netflix']],
                'overview' => 'Miles Morales viaja por el multiverso y choca con un equipo de Spider-People.',
            ],
        ]);

        // Estrenos futuros (fechas relativas) para el Radar Semanal.
        $movies['duneMessiah'] = $this->upsertMedia(MediaType::Movie, '1152971', [
            'title' => 'Dune: Messiah',
            'release_year' => Carbon::now()->addDays(21)->year,
            'release_date' => $this->daysFromNow(21),
            'poster_path' => $this->placeholderPoster('Dune Messiah', '#a16207'),
            'backdrop_path' => $this->placeholderBackdrop('Dune Messiah', '#a16207'),
            'dominant_color' => '#a16207',
            'total_runtime_min' => null,
            'metadata' => [
                'genres' => ['Ciencia ficción', 'Aventura'],
                'overview' => 'Tercera entrega de la saga de Arrakis (demo: fecha relativa para el Radar).',
            ],
        ]);

        $movies['doomsday'] = $this->upsertMedia(MediaType::Movie, '560020', [
            'title' => 'Avengers: Doomsday',
            'release_year' => Carbon::now()->addDays(27)->year,
            'release_date' => $this->daysFromNow(27),
            'poster_path' => $this->placeholderPoster('Avengers Doomsday', '#7f1d1d'),
            'backdrop_path' => $this->placeholderBackdrop('Avengers Doomsday', '#7f1d1d'),
            'dominant_color' => '#7f1d1d',
            'total_runtime_min' => null,
            'metadata' => [
                'genres' => ['Acción', 'Aventura'],
                'overview' => 'Los Vengadores se enfrentan a una amenaza del multiverso (demo: fecha relativa).',
            ],
        ]);

        $movies['marvels'] = $this->upsertMedia(MediaType::Movie, '609681', [
            'title' => 'The Marvels',
            'release_year' => 2023,
            'release_date' => '2023-11-08',
            'poster_path' => $this->placeholderPoster('The Marvels', '#9d174d'),
            'backdrop_path' => $this->placeholderBackdrop('The Marvels', '#9d174d'),
            'dominant_color' => '#9d174d',
            'total_runtime_min' => 105,
            'metadata' => [
                'genres' => ['Acción', 'Ciencia ficción'],
                'overview' => 'Tres heroínas intercambian sus poderes y deben trabajar juntas.',
            ],
        ]);

        return $movies;
    }

    /**
     * @return array<string, MediaItem>
     */
    private function seedSeries(): array
    {
        $series = [];

        // ── The Last of Us: en curso, con episodios estrenándose esta semana. ──
        $series['tlou'] = $this->upsertMedia(MediaType::Tv, '100084', [
            'title' => 'The Last of Us',
            'release_year' => 2023,
            'release_date' => '2023-01-15',
            'series_status' => 'Returning Series',
            'poster_path' => $this->placeholderPoster('The Last of Us', '#3f6212'),
            'backdrop_path' => $this->placeholderBackdrop('The Last of Us', '#3f6212'),
            'dominant_color' => '#3f6212',
            'total_runtime_min' => 58,
            'metadata' => [
                'genres' => ['Drama', 'Ciencia ficción'],
                'providers' => ['flatrate' => ['Max']],
                'overview' => 'Un contrabandista escolta a una adolescente por una América devastada por un hongo.',
                'in_production' => true,
            ],
        ]);

        $this->upsertSeasons($series['tlou'], [
            0 => [
                'name' => 'Especiales',
                'air_date' => '2023-03-05',
                'episodes' => [
                    [1, 'Making of The Last of Us', '2023-03-05', 20],
                ],
            ],
            1 => [
                'name' => 'Temporada 1',
                'air_date' => '2023-01-15',
                'episodes' => [
                    [1, "When You're Lost in the Darkness", '2023-01-15', 81],
                    [2, 'Infected', '2023-01-22', 53],
                    [3, 'Long, Long Time', '2023-01-29', 76],
                    [4, 'Please Hold to My Hand', '2023-02-05', 45],
                    [5, 'Endure and Survive', '2023-02-12', 59],
                    [6, 'Kin', '2023-02-19', 59],
                    [7, 'Left Behind', '2023-02-26', 55],
                    [8, 'When We Are in Need', '2023-03-05', 51],
                    [9, 'Look for the Light', '2023-03-12', 43],
                ],
            ],
            2 => [
                'name' => 'Temporada 2',
                'air_date' => $this->daysAgo(21),
                'episodes' => [
                    [1, 'Future Days', $this->daysAgo(21), 56],
                    [2, 'Through the Valley', $this->daysAgo(14), 54],
                    [3, 'The Path', $this->daysAgo(7), 58],
                    [4, 'Day One', $this->daysFromNow(2), 55],
                    [5, 'Feel Her Love', $this->daysFromNow(5), 57],
                ],
            ],
        ]);

        // ── Shōgun: al día con lo emitido, con estrenos esta semana. ──
        $series['shogun'] = $this->upsertMedia(MediaType::Tv, '124364', [
            'title' => 'Shōgun',
            'release_year' => 2024,
            'release_date' => '2024-02-27',
            'series_status' => 'Returning Series',
            'poster_path' => $this->placeholderPoster('Shogun', '#991b1b'),
            'backdrop_path' => $this->placeholderBackdrop('Shogun', '#991b1b'),
            'dominant_color' => '#991b1b',
            'total_runtime_min' => 58,
            'metadata' => [
                'genres' => ['Drama', 'Historia'],
                'providers' => ['flatrate' => ['Disney+']],
                'overview' => 'En el Japón feudal, un navegante inglés se ve envuelto en la guerra por el shogunato.',
                'in_production' => true,
            ],
        ]);

        $this->upsertSeasons($series['shogun'], [
            1 => [
                'name' => 'Temporada 1',
                'air_date' => '2024-02-27',
                'episodes' => [
                    [1, 'Anjin', '2024-02-27', 60],
                    [2, 'Servants of Two Masters', '2024-03-05', 57],
                    [3, 'Tomorrow Is Tomorrow', '2024-03-12', 58],
                    [4, 'The Eightfold Fence', '2024-03-19', 56],
                    [5, 'Broken to the Fist', '2024-03-26', 57],
                    [6, 'Ladies of the Willow World', '2024-04-02', 58],
                    [7, 'A Stick of Time', '2024-04-09', 55],
                    [8, 'The Abyss of Life', '2024-04-16', 57],
                    [9, 'Crimson Sky', '2024-04-23', 58],
                    [10, 'A Dream of a Dream', '2024-04-30', 60],
                ],
            ],
            2 => [
                'name' => 'Temporada 2',
                'air_date' => $this->daysAgo(10),
                'episodes' => [
                    [1, 'El nuevo shōgun', $this->daysAgo(10), 58],
                    [2, 'Consejos de guerra', $this->daysAgo(4), 57],
                    [3, 'Episodio 3', $this->daysFromNow(3), 59],
                    [4, 'Episodio 4', $this->daysFromNow(6), 58],
                ],
            ],
        ]);

        // ── Breaking Bad: finalizada (se siembra su temporada 1). ──
        $series['breakingBad'] = $this->upsertMedia(MediaType::Tv, '1396', [
            'title' => 'Breaking Bad',
            'release_year' => 2008,
            'release_date' => '2008-01-20',
            'series_status' => 'Ended',
            'poster_path' => $this->placeholderPoster('Breaking Bad', '#ca8a04'),
            'backdrop_path' => $this->placeholderBackdrop('Breaking Bad', '#ca8a04'),
            'dominant_color' => '#ca8a04',
            'total_runtime_min' => 47,
            'metadata' => [
                'genres' => ['Drama', 'Crimen'],
                'providers' => ['flatrate' => ['Netflix']],
                'overview' => 'Un profesor de química entra en el mundo de la fabricación de metanfetamina.',
                'in_production' => false,
            ],
        ]);

        $this->upsertSeasons($series['breakingBad'], [
            1 => [
                'name' => 'Temporada 1',
                'air_date' => '2008-01-20',
                'episodes' => [
                    [1, 'Pilot', '2008-01-20', 58],
                    [2, "Cat's in the Bag...", '2008-01-27', 48],
                    [3, "And the Bag's in the River", '2008-02-10', 48],
                    [4, 'Cancer Man', '2008-02-17', 48],
                    [5, 'Gray Matter', '2008-02-24', 48],
                    [6, "Crazy Handful of Nothin'", '2008-03-02', 47],
                    [7, 'A No-Rough-Stuff-Type Deal', '2008-03-09', 47],
                ],
            ],
        ]);

        return $series;
    }

    /**
     * @return array<string, MediaItem>
     */
    private function seedGames(): array
    {
        $games = [];

        $games['eldenRing'] = $this->upsertMedia(MediaType::Game, '119171', [
            'title' => 'Elden Ring',
            'release_year' => 2022,
            'release_date' => '2022-02-25',
            'poster_path' => $this->placeholderPoster('Elden Ring', '#a16207'),
            'backdrop_path' => $this->placeholderBackdrop('Elden Ring', '#a16207'),
            'dominant_color' => '#a16207',
            'metadata' => [
                'genres' => ['Rol de acción'],
                'platforms' => ['PC', 'PlayStation 5', 'Xbox Series X|S'],
                'developers' => ['FromSoftware'],
                'publishers' => ['Bandai Namco'],
                'overview' => 'Un Sinluz explora las Tierras Intermedias para reclamar el Círculo de Elden.',
            ],
        ]);

        $games['zelda'] = $this->upsertMedia(MediaType::Game, '133160', [
            'title' => 'The Legend of Zelda: Tears of the Kingdom',
            'release_year' => 2023,
            'release_date' => '2023-05-12',
            'poster_path' => $this->placeholderPoster('Zelda TOTK', '#15803d'),
            'backdrop_path' => $this->placeholderBackdrop('Zelda TOTK', '#15803d'),
            'dominant_color' => '#15803d',
            'metadata' => [
                'genres' => ['Aventura', 'Acción'],
                'platforms' => ['Switch'],
                'developers' => ['Nintendo EPD'],
                'publishers' => ['Nintendo'],
                'overview' => 'Link despierta sobre las islas del cielo y explora las profundidades de Hyrule.',
            ],
        ]);

        $games['hades'] = $this->upsertMedia(MediaType::Game, '113378', [
            'title' => 'Hades',
            'release_year' => 2020,
            'release_date' => '2020-09-17',
            'poster_path' => $this->placeholderPoster('Hades', '#b91c1c'),
            'backdrop_path' => $this->placeholderBackdrop('Hades', '#b91c1c'),
            'dominant_color' => '#b91c1c',
            'metadata' => [
                'genres' => ['Roguelike', 'Acción'],
                'platforms' => ['PC', 'Switch', 'PlayStation 5'],
                'developers' => ['Supergiant Games'],
                'publishers' => ['Supergiant Games'],
                'overview' => 'Zagreo escapa del Infierno una y otra vez con la ayuda de los dioses del Olimpo.',
            ],
        ]);

        $games['hollowKnight'] = $this->upsertMedia(MediaType::Game, '103639', [
            'title' => 'Hollow Knight',
            'release_year' => 2017,
            'release_date' => '2017-02-24',
            'poster_path' => $this->placeholderPoster('Hollow Knight', '#1e3a8a'),
            'backdrop_path' => $this->placeholderBackdrop('Hollow Knight', '#1e3a8a'),
            'dominant_color' => '#1e3a8a',
            'metadata' => [
                'genres' => ['Metroidvania', 'Acción'],
                'platforms' => ['PC', 'Switch'],
                'developers' => ['Team Cherry'],
                'publishers' => ['Team Cherry'],
                'overview' => 'Un caballero sin nombre recorre el reino en ruinas de Hallownest.',
            ],
        ]);

        // Estrenos futuros (fechas relativas) para el Radar Semanal.
        $games['gta6'] = $this->upsertMedia(MediaType::Game, '102123', [
            'title' => 'Grand Theft Auto VI',
            'release_year' => Carbon::now()->addDays(9)->year,
            'release_date' => $this->daysFromNow(9),
            'poster_path' => $this->placeholderPoster('GTA VI', '#2563eb'),
            'backdrop_path' => $this->placeholderBackdrop('GTA VI', '#2563eb'),
            'dominant_color' => '#2563eb',
            'metadata' => [
                'genres' => ['Acción', 'Mundo abierto'],
                'platforms' => ['PlayStation 5', 'Xbox Series X|S'],
                'developers' => ['Rockstar Games'],
                'publishers' => ['Rockstar Games'],
                'overview' => 'Regreso a Vice City en un mundo abierto criminal (demo: fecha relativa).',
            ],
        ]);

        $games['metroid'] = $this->upsertMedia(MediaType::Game, '134001', [
            'title' => 'Metroid Prime 4: Beyond',
            'release_year' => Carbon::now()->addDays(23)->year,
            'release_date' => $this->daysFromNow(23),
            'poster_path' => $this->placeholderPoster('Metroid Prime 4', '#c2410c'),
            'backdrop_path' => $this->placeholderBackdrop('Metroid Prime 4', '#c2410c'),
            'dominant_color' => '#c2410c',
            'metadata' => [
                'genres' => ['Aventura', 'Shooter'],
                'platforms' => ['Switch'],
                'developers' => ['Retro Studios'],
                'publishers' => ['Nintendo'],
                'overview' => 'Samus Aran regresa en una nueva expedición por el cosmos (demo: fecha relativa).',
            ],
        ]);

        return $games;
    }

    /**
     * Títulos populares SIN seguimiento: materia prima para que el Modo
     * Ráfaga funcione en local incluso sin claves de TMDB/IGDB.
     */
    private function seedDiscoveryItems(): void
    {
        $this->upsertMedia(MediaType::Movie, '872585', [
            'title' => 'Oppenheimer',
            'release_year' => 2023,
            'release_date' => '2023-07-19',
            'poster_path' => $this->placeholderPoster('Oppenheimer', '#78350f'),
            'backdrop_path' => $this->placeholderBackdrop('Oppenheimer', '#78350f'),
            'dominant_color' => '#78350f',
            'total_runtime_min' => 180,
            'metadata' => [
                'genres' => ['Drama', 'Historia'],
                'overview' => 'El físico que lideró el proyecto de la bomba atómica enfrenta sus consecuencias.',
            ],
        ]);

        $this->upsertMedia(MediaType::Movie, '361743', [
            'title' => 'Top Gun: Maverick',
            'release_year' => 2022,
            'release_date' => '2022-05-24',
            'poster_path' => $this->placeholderPoster('Top Gun Maverick', '#1e40af'),
            'backdrop_path' => $this->placeholderBackdrop('Top Gun Maverick', '#1e40af'),
            'dominant_color' => '#1e40af',
            'total_runtime_min' => 130,
            'metadata' => [
                'genres' => ['Acción', 'Drama'],
                'overview' => 'Un veterano piloto regresa a la academia para entrenar a la nueva generación.',
            ],
        ]);

        $this->upsertMedia(MediaType::Game, '19561', [
            'title' => 'God of War Ragnarök',
            'release_year' => 2022,
            'release_date' => '2022-11-09',
            'poster_path' => $this->placeholderPoster('God of War Ragnarok', '#3730a3'),
            'backdrop_path' => $this->placeholderBackdrop('God of War Ragnarok', '#3730a3'),
            'dominant_color' => '#3730a3',
            'metadata' => [
                'genres' => ['Acción', 'Aventura'],
                'platforms' => ['PlayStation 5', 'PC'],
                'developers' => ['Santa Monica Studio'],
                'overview' => 'Kratos y Atrebus enfrentan el Ragnarök en los Nueve Reinos.',
            ],
        ]);

        $this->upsertMedia(MediaType::Game, '18316', [
            'title' => 'Hollow Knight: Silksong',
            'release_year' => 2025,
            'release_date' => '2025-09-04',
            'poster_path' => $this->placeholderPoster('Silksong', '#9f1239'),
            'backdrop_path' => $this->placeholderBackdrop('Silksong', '#9f1239'),
            'dominant_color' => '#9f1239',
            'metadata' => [
                'genres' => ['Metroidvania', 'Acción'],
                'platforms' => ['PC', 'Switch'],
                'developers' => ['Team Cherry'],
                'overview' => 'Hornet explora el reino de Pharloom en esta secuela de Hollow Knight.',
            ],
        ]);

        $this->upsertMedia(MediaType::Tv, '76331', [
            'title' => 'Succession',
            'release_year' => 2018,
            'release_date' => '2018-06-03',
            'series_status' => 'Ended',
            'poster_path' => $this->placeholderPoster('Succession', '#0f766e'),
            'backdrop_path' => $this->placeholderBackdrop('Succession', '#0f766e'),
            'dominant_color' => '#0f766e',
            'total_runtime_min' => 62,
            'metadata' => [
                'genres' => ['Drama'],
                'overview' => 'Los hijos de un magnate de los medios disputan el control del imperio familiar.',
                'in_production' => false,
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // Seguimiento de usuarios.
    // ──────────────────────────────────────────────────────────────

    /**
     * @param array<string, MediaItem> $movies
     * @param array<string, MediaItem> $series
     * @param array<string, MediaItem> $games
     */
    private function seedDanielTracking(User $daniel, array $movies, array $series, array $games): void
    {
        // Películas.
        $this->upsertTracking($daniel, $movies['dune2'], [
            'status' => TrackingStatus::Completed->value,
            'progress_percent' => 100.00,
            'rating' => 9,
            'minutes_consumed' => 167,
            'started_at' => '2024-03-01 21:00:00',
            'completed_at' => '2024-03-01 23:50:00',
            'last_interacted_at' => '2024-03-01 23:50:00',
        ]);

        $this->upsertTracking($daniel, $movies['bladeRunner'], [
            'status' => TrackingStatus::Completed->value,
            'progress_percent' => 100.00,
            'rating' => 9,
            'rewatch_count' => 1,
            'minutes_consumed' => 328,
            'started_at' => '2023-12-26 20:30:00',
            'completed_at' => '2023-12-26 23:15:00',
            'last_interacted_at' => '2024-01-02 22:00:00',
        ]);

        $this->upsertTracking($daniel, $movies['interstellar'], [
            'status' => TrackingStatus::Completed->value,
            'progress_percent' => 100.00,
            'rating' => 10,
            'rewatch_count' => 2,
            'minutes_consumed' => 507,
            'started_at' => '2022-05-10 21:00:00',
            'completed_at' => '2022-05-10 23:55:00',
            'last_interacted_at' => '2024-06-15 19:00:00',
        ]);

        $this->upsertTracking($daniel, $movies['spiderVerse'], [
            'status' => TrackingStatus::Paused->value,
            'progress_percent' => 55.00,
            'minutes_consumed' => 77,
            'context_note' => 'Minuto 24:10: vuelvo con palomitas el finde',
            'started_at' => '2024-04-12 22:10:00',
            'last_interacted_at' => '2024-04-13 00:05:00',
        ]);

        $this->upsertTracking($daniel, $movies['duneMessiah'], [
            'status' => TrackingStatus::Planned->value,
            'progress_percent' => 0.00,
            'minutes_consumed' => 0,
            'last_interacted_at' => now()->subDays(3)->toDateTimeString(),
        ]);

        $this->upsertTracking($daniel, $movies['doomsday'], [
            'status' => TrackingStatus::Planned->value,
            'progress_percent' => 0.00,
            'minutes_consumed' => 0,
            'last_interacted_at' => now()->subDays(1)->toDateTimeString(),
        ]);

        // Descartada en el Modo Ráfaga: no debe volver a aparecer.
        $this->upsertTracking($daniel, $movies['marvels'], [
            'status' => TrackingStatus::Dismissed->value,
            'progress_percent' => 0.00,
            'minutes_consumed' => 0,
            'last_interacted_at' => now()->subDays(10)->toDateTimeString(),
        ]);

        // Series (el progreso y los vistos se derivan del puntero actual).
        $this->seedSeriesTracking($daniel, $series['tlou'], 2, 2, TrackingStatus::InProgress, 'Me quedé en el cap 2 de la temporada 2; retomar antes del estreno del 4', [
            'rating' => 9,
            'started_at' => '2023-02-01 21:00:00',
            'last_interacted_at' => now()->subDays(7)->toDateTimeString(),
        ]);

        $this->seedSeriesTracking($daniel, $series['shogun'], 2, 2, TrackingStatus::UpToDate, null, [
            'rating' => 10,
            'started_at' => '2024-03-05 21:30:00',
            'last_interacted_at' => now()->subDays(4)->toDateTimeString(),
        ]);

        $this->seedSeriesTracking($daniel, $series['breakingBad'], 1, 7, TrackingStatus::Completed, null, [
            'rating' => 10,
            'rewatch_count' => 1,
            'started_at' => '2021-01-15 20:00:00',
            'completed_at' => '2021-02-20 23:00:00',
            'last_interacted_at' => '2021-02-20 23:00:00',
        ]);

        // Videojuegos.
        $this->upsertTracking($daniel, $games['eldenRing'], [
            'status' => TrackingStatus::InProgress->value,
            'progress_percent' => 62.00,
            'hours_played' => 87.5,
            'minutes_consumed' => 5250,
            'platform_used' => 'PC',
            'rating' => 10,
            'context_note' => 'Me quedé en el jefe del cap 4 (Caballero de la Aguja)',
            'started_at' => now()->subDays(120)->toDateTimeString(),
            'last_interacted_at' => now()->subDays(2)->toDateTimeString(),
        ]);

        $this->upsertTracking($daniel, $games['zelda'], [
            'status' => TrackingStatus::Completed->value,
            'progress_percent' => 100.00,
            'hours_played' => 95.0,
            'minutes_consumed' => 5700,
            'platform_used' => 'Switch',
            'rating' => 10,
            'started_at' => '2023-05-12 18:00:00',
            'completed_at' => '2023-08-30 22:00:00',
            'last_interacted_at' => '2023-08-30 22:00:00',
        ]);

        $this->upsertTracking($daniel, $games['hades'], [
            'status' => TrackingStatus::Completed100->value,
            'progress_percent' => 100.00,
            'hours_played' => 120.0,
            'minutes_consumed' => 7200,
            'platform_used' => 'PC',
            'rating' => 10,
            'started_at' => '2020-09-17 16:00:00',
            'completed_at' => '2021-03-10 21:30:00',
            'last_interacted_at' => '2021-03-10 21:30:00',
        ]);

        $this->upsertTracking($daniel, $games['hollowKnight'], [
            'status' => TrackingStatus::Paused->value,
            'progress_percent' => 48.00,
            'hours_played' => 30.5,
            'minutes_consumed' => 1830,
            'platform_used' => 'Switch',
            'context_note' => 'Me quedé en el jefe del Coliseo; retomar con la build de aguja rápida',
            'started_at' => now()->subDays(200)->toDateTimeString(),
            'last_interacted_at' => now()->subDays(45)->toDateTimeString(),
        ]);

        $this->upsertTracking($daniel, $games['gta6'], [
            'status' => TrackingStatus::Planned->value,
            'progress_percent' => 0.00,
            'minutes_consumed' => 0,
            'platform_used' => 'PlayStation 5',
            'last_interacted_at' => now()->subDays(2)->toDateTimeString(),
        ]);

        $this->upsertTracking($daniel, $games['metroid'], [
            'status' => TrackingStatus::Planned->value,
            'progress_percent' => 0.00,
            'minutes_consumed' => 0,
            'platform_used' => 'Switch',
            'last_interacted_at' => now()->subDays(5)->toDateTimeString(),
        ]);
    }

    /**
     * @param array<string, MediaItem> $movies
     * @param array<string, MediaItem> $series
     * @param array<string, MediaItem> $games
     */
    private function seedAnaTracking(User $ana, array $movies, array $series, array $games): void
    {
        $this->upsertTracking($ana, $movies['dune2'], [
            'status' => TrackingStatus::Completed->value,
            'progress_percent' => 100.00,
            'rating' => 8,
            'minutes_consumed' => 167,
            'started_at' => '2024-03-02 20:00:00',
            'completed_at' => '2024-03-02 22:50:00',
            'last_interacted_at' => '2024-03-02 22:50:00',
        ]);

        $this->seedSeriesTracking($ana, $series['shogun'], 2, 2, TrackingStatus::UpToDate, null, [
            'rating' => 9,
            'started_at' => '2024-03-10 21:00:00',
            'last_interacted_at' => now()->subDays(4)->toDateTimeString(),
        ]);

        $this->upsertTracking($ana, $games['eldenRing'], [
            'status' => TrackingStatus::InProgress->value,
            'progress_percent' => 15.00,
            'hours_played' => 12.0,
            'minutes_consumed' => 720,
            'platform_used' => 'PlayStation 5',
            'context_note' => 'Voy por Limgrave, sin mapas ni guías',
            'started_at' => now()->subDays(20)->toDateTimeString(),
            'last_interacted_at' => now()->subDays(6)->toDateTimeString(),
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // Utilidades de siembra.
    // ──────────────────────────────────────────────────────────────

    private function upsertUser(string $name, string $email): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password'],
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function upsertMedia(MediaType $type, string $externalId, array $attributes): MediaItem
    {
        return MediaItem::updateOrCreate(
            ['type' => $type, 'external_id' => $externalId],
            $attributes,
        );
    }

    /**
     * @param array<int, array{name: string, air_date: string, episodes: list<array{0: int, 1: string, 2: string, 3: int}>}> $seasons
     */
    private function upsertSeasons(MediaItem $series, array $seasons): void
    {
        foreach ($seasons as $seasonNumber => $seasonData) {
            $season = Season::updateOrCreate(
                ['media_item_id' => $series->id, 'season_number' => $seasonNumber],
                [
                    'name' => $seasonData['name'],
                    'episode_count' => count($seasonData['episodes']),
                    'air_date' => $seasonData['air_date'],
                ],
            );

            foreach ($seasonData['episodes'] as [$episodeNumber, $title, $airDate, $runtime]) {
                Episode::updateOrCreate(
                    ['season_id' => $season->id, 'episode_number' => $episodeNumber],
                    [
                        'media_item_id' => $series->id,
                        'season_number' => $seasonNumber,
                        'title' => $title,
                        'air_date' => $airDate,
                        'runtime_min' => $runtime,
                    ],
                );
            }
        }

        // Denominador del progreso: episodios regulares ya emitidos.
        $series->aired_episodes_count = $this->countAiredRegularEpisodes($series);
        $series->save();
    }

    /**
     * Siembra el seguimiento de una serie calculando progreso, minutos
     * consumidos y episodios vistos a partir del puntero (temporada, episodio),
     * exactamente con la semántica que aplicará el TrackingService.
     *
     * @param array<string, mixed> $extra
     */
    private function seedSeriesTracking(
        User $user,
        MediaItem $series,
        int $currentSeason,
        int $currentEpisode,
        TrackingStatus $status,
        ?string $contextNote,
        array $extra = [],
    ): void {
        $aired = $series->episodes()
            ->where('season_number', '>', 0)
            ->where(function ($query): void {
                $query->whereNull('air_date')->orWhereDate('air_date', '<=', Carbon::now());
            })
            ->get();

        $watched = $aired->filter(function (Episode $episode) use ($currentSeason, $currentEpisode): bool {
            if ($episode->season_number < $currentSeason) {
                return true;
            }

            return $episode->season_number === $currentSeason
                && $episode->episode_number <= $currentEpisode;
        })->values();

        foreach ($watched as $episode) {
            UserEpisodeWatch::firstOrCreate(
                ['user_id' => $user->id, 'episode_id' => $episode->id],
                [
                    'media_item_id' => $series->id,
                    'watched_at' => Carbon::parse($episode->air_date ?? now())->addHours(21)->toDateTimeString(),
                ],
            );
        }

        $minutesConsumed = (int) $watched->sum(
            static fn (Episode $episode): int => $episode->runtime_min ?? 0,
        );

        $progress = $aired->count() > 0
            ? round($watched->count() / $aired->count() * 100, 2)
            : 0.0;

        $this->upsertTracking($user, $series, array_merge([
            'status' => $status->value,
            'progress_percent' => $progress,
            'current_season' => $currentSeason,
            'current_episode' => $currentEpisode,
            'minutes_consumed' => $minutesConsumed,
            'context_note' => $contextNote,
        ], $extra));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function upsertTracking(User $user, MediaItem $item, array $attributes): UserMediaTracking
    {
        return UserMediaTracking::updateOrCreate(
            ['user_id' => $user->id, 'media_item_id' => $item->id],
            $attributes,
        );
    }

    private function countAiredRegularEpisodes(MediaItem $series): int
    {
        return $series->episodes()
            ->where('season_number', '>', 0)
            ->where(function ($query): void {
                $query->whereNull('air_date')->orWhereDate('air_date', '<=', Carbon::now());
            })
            ->count();
    }

    private function daysFromNow(int $days): string
    {
        return Carbon::now()->addDays($days)->toDateString();
    }

    private function daysAgo(int $days): string
    {
        return Carbon::now()->subDays($days)->toDateString();
    }

    private function placeholderPoster(string $title, string $hex): string
    {
        return sprintf(
            'https://placehold.co/500x750/%s/f8fafc?text=%s',
            ltrim($hex, '#'),
            rawurlencode($title),
        );
    }

    private function placeholderBackdrop(string $title, string $hex): string
    {
        return sprintf(
            'https://placehold.co/780x440/%s/f8fafc?text=%s',
            ltrim($hex, '#'),
            rawurlencode($title),
        );
    }
}
