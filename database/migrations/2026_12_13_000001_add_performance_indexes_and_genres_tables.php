<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Optimización de rendimiento y escalabilidad:
 *  - Índices sobre air_date, release_date, series_status y title para Radar Semanal y Biblioteca.
 *  - Normalización de géneros (`genres` + `genre_media_item`) para filtrar en SQL sin escanear JSON en PHP.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('episodes', function (Blueprint $table): void {
            $table->index(['season_number', 'air_date'], 'episodes_season_air_date_idx');
            $table->index('air_date', 'episodes_air_date_idx');
        });

        Schema::table('seasons', function (Blueprint $table): void {
            $table->index(['season_number', 'air_date'], 'seasons_number_air_date_idx');
            $table->index('air_date', 'seasons_air_date_idx');
        });

        Schema::table('media_items', function (Blueprint $table): void {
            $table->index(['type', 'release_date'], 'media_items_type_release_date_idx');
            $table->index('series_status', 'media_items_series_status_idx');
            $table->index('title', 'media_items_title_idx');
        });

        Schema::create('genres', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('genre_media_item', function (Blueprint $table): void {
            $table->foreignId('genre_id')
                ->constrained('genres')
                ->cascadeOnDelete();
            $table->foreignId('media_item_id')
                ->constrained('media_items')
                ->cascadeOnDelete();

            $table->primary(['genre_id', 'media_item_id']);
            $table->index(['media_item_id', 'genre_id'], 'genre_media_item_media_genre_idx');
        });

        $this->backfillExistingGenres();
    }

    public function down(): void
    {
        Schema::dropIfExists('genre_media_item');
        Schema::dropIfExists('genres');

        Schema::table('media_items', function (Blueprint $table): void {
            $table->dropIndex('media_items_type_release_date_idx');
            $table->dropIndex('media_items_series_status_idx');
            $table->dropIndex('media_items_title_idx');
        });

        Schema::table('seasons', function (Blueprint $table): void {
            $table->dropIndex('seasons_number_air_date_idx');
            $table->dropIndex('seasons_air_date_idx');
        });

        Schema::table('episodes', function (Blueprint $table): void {
            $table->dropIndex('episodes_season_air_date_idx');
            $table->dropIndex('episodes_air_date_idx');
        });
    }

    private function backfillExistingGenres(): void
    {
        $genreCache = [];
        $now = now();

        DB::table('media_items')
            ->select(['id', 'metadata'])
            ->whereNotNull('metadata')
            ->orderBy('id')
            ->chunkById(100, function ($items) use (&$genreCache, $now): void {
                $pivotRows = [];

                foreach ($items as $item) {
                    $metadata = is_string($item->metadata)
                        ? json_decode($item->metadata, true)
                        : (array) $item->metadata;

                    if (! is_array($metadata) || ! isset($metadata['genres']) || ! is_array($metadata['genres'])) {
                        continue;
                    }

                    $names = array_values(array_unique(array_filter(array_map(
                        static fn (mixed $g): string => mb_substr(trim((string) $g), 0, 80),
                        $metadata['genres'],
                    ))));

                    foreach ($names as $name) {
                        if (! isset($genreCache[$name])) {
                            $slug = Str::slug($name);

                            if ($slug === '') {
                                $slug = 'genre-' . md5($name);
                            }

                            $existingId = DB::table('genres')
                                ->where('name', $name)
                                ->orWhere('slug', $slug)
                                ->value('id');

                            if ($existingId !== null) {
                                $genreCache[$name] = (int) $existingId;
                            } else {
                                $genreCache[$name] = (int) DB::table('genres')->insertGetId([
                                    'name' => $name,
                                    'slug' => $slug,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }
                        }

                        $pivotRows[] = [
                            'genre_id' => $genreCache[$name],
                            'media_item_id' => (int) $item->id,
                        ];
                    }
                }

                if ($pivotRows !== []) {
                    DB::table('genre_media_item')->insertOrIgnore($pivotRows);
                }
            });
    }
};
