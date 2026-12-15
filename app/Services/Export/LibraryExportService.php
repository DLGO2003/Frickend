<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Enums\TrackingStatus;
use App\Models\CustomList;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use Illuminate\Support\Collection;

/**
 * Genera respaldos portables de la biblioteca personal del usuario en JSON y CSV.
 *
 * Aislamiento estricto: únicamente incluye datos pertenecientes al usuario autenticado
 * y nunca expone credenciales ni información privada de otros usuarios.
 */
final class LibraryExportService
{
    /**
     * Estructura completa JSON (biblioteca, episodios vistos y listas propias).
     *
     * @return array<string, mixed>
     */
    public function buildJsonPayload(User $user): array
    {
        $trackings = $this->userTrackings($user);

        // Episodios vistos del usuario agrupados por media_item_id en 1 sola consulta.
        $watchesByMedia = UserEpisodeWatch::query()
            ->where('user_episode_watches.user_id', $user->id)
            ->join('episodes', 'episodes.id', '=', 'user_episode_watches.episode_id')
            ->orderBy('episodes.season_number')
            ->orderBy('episodes.episode_number')
            ->get([
                'user_episode_watches.media_item_id',
                'user_episode_watches.watched_at',
                'episodes.season_number',
                'episodes.episode_number',
                'episodes.title',
            ])
            ->groupBy('media_item_id');

        $library = $trackings->map(static function (UserMediaTracking $tracking) use ($watchesByMedia): array {
            $item = $tracking->mediaItem;
            $genres = array_values(array_filter(array_map('strval', (array) ($item->metadata['genres'] ?? []))));

            $entry = [
                'type' => $item->type->value,
                'external_id' => $item->external_id,
                'title' => $item->title,
                'release_year' => $item->release_year,
                'release_date' => $item->release_date?->toDateString(),
                'genres' => $genres,
                'status' => $tracking->status->value,
                'status_label' => $tracking->status->label(),
                'progress_percent' => $tracking->progressValue(),
                'current_season' => $item->type->isTv() ? $tracking->current_season : null,
                'current_episode' => $item->type->isTv() ? $tracking->current_episode : null,
                'hours_played' => $item->type->isGame() ? $tracking->hoursPlayedValue() : null,
                'minutes_consumed' => (int) $tracking->minutes_consumed,
                'rating' => $tracking->rating,
                'context_note' => $tracking->context_note,
                'started_at' => $tracking->started_at?->toIso8601String(),
                'completed_at' => $tracking->completed_at?->toIso8601String(),
                'last_interacted_at' => $tracking->last_interacted_at?->toIso8601String(),
            ];

            if ($item->type->isTv()) {
                $entry['watched_episodes'] = ($watchesByMedia->get($item->id) ?? collect())
                    ->map(static fn (object $row): array => [
                        'code' => sprintf('S%02dE%02d', (int) $row->season_number, (int) $row->episode_number),
                        'season' => (int) $row->season_number,
                        'episode' => (int) $row->episode_number,
                        'title' => $row->title,
                        'watched_at' => $row->watched_at !== null ? (string) $row->watched_at : null,
                    ])
                    ->values()
                    ->all();
            }

            return $entry;
        })->values()->all();

        $lists = CustomList::query()
            ->ownedBy($user)
            ->with(['items.mediaItem'])
            ->orderBy('name')
            ->get()
            ->map(static fn (CustomList $list): array => [
                'name' => $list->name,
                'type' => $list->type->value,
                'description' => $list->description,
                'is_public' => $list->is_public,
                'items' => $list->items->map(static fn ($listItem): array => [
                    'position' => $listItem->position,
                    'type' => $listItem->mediaItem->type->value,
                    'external_id' => $listItem->mediaItem->external_id,
                    'title' => $listItem->mediaItem->title,
                    'season_number' => $listItem->season_number,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'schema_version' => '1.0',
            'app' => 'Frickend',
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'summary' => [
                'total_items' => count($library),
                'movies' => $trackings->filter(static fn (UserMediaTracking $t): bool => $t->mediaItem->type->isMovie())->count(),
                'series' => $trackings->filter(static fn (UserMediaTracking $t): bool => $t->mediaItem->type->isTv())->count(),
                'games' => $trackings->filter(static fn (UserMediaTracking $t): bool => $t->mediaItem->type->isGame())->count(),
                'lists' => count($lists),
            ],
            'library' => $library,
            'lists' => $lists,
        ];
    }

    /**
     * Genera un CSV UTF-8 con BOM (compatible con Excel y Google Sheets) y
     * saneamiento contra inyección de fórmulas.
     */
    public function buildCsvString(User $user): string
    {
        $trackings = $this->userTrackings($user);

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        // BOM UTF-8 para tildes y eñes en Excel.
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Título',
            'Tipo',
            'Año',
            'Estado',
            'Progreso (%)',
            'Temporada',
            'Episodio',
            'Horas jugadas',
            'Minutos consumidos',
            'Calificación (1-10)',
            'Géneros',
            'Nota de retorno',
            'Fecha inicio',
            'Fecha completado',
            'Última interacción',
        ], ';');

        foreach ($trackings as $tracking) {
            $item = $tracking->mediaItem;
            $genres = implode(', ', array_filter(array_map('strval', (array) ($item->metadata['genres'] ?? []))));

            fputcsv($stream, [
                $this->sanitizeCsvCell($item->title),
                $item->type->label(),
                $item->release_year ?? '',
                $tracking->status->label(),
                number_format($tracking->progressValue(), 2, '.', ''),
                $item->type->isTv() ? $tracking->current_season : '',
                $item->type->isTv() ? $tracking->current_episode : '',
                $item->type->isGame() ? number_format($tracking->hoursPlayedValue(), 1, '.', '') : '',
                (int) $tracking->minutes_consumed,
                $tracking->rating ?? '',
                $this->sanitizeCsvCell($genres),
                $this->sanitizeCsvCell((string) ($tracking->context_note ?? '')),
                $tracking->started_at?->format('Y-m-d') ?? '',
                $tracking->completed_at?->format('Y-m-d') ?? '',
                $tracking->last_interacted_at?->format('Y-m-d H:i') ?? '',
            ], ';');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * @return Collection<int, UserMediaTracking>
     */
    private function userTrackings(User $user): Collection
    {
        return UserMediaTracking::query()
            ->forUser($user)
            ->where('status', '!=', TrackingStatus::Dismissed->value)
            ->with('mediaItem')
            ->orderByDesc('last_interacted_at')
            ->get();
    }

    /**
     * Evita CSV Formula Injection en hojas de cálculo (Excel / Sheets).
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
