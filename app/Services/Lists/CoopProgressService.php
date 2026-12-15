<?php

declare(strict_types=1);

namespace App\Services\Lists;

use App\Enums\TrackingStatus;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Motor de progreso colectivo (consenso) y notificaciones para listas compartidas (Co-op).
 *
 * Reglas:
 *  - Cada integrante marca su propio avance y conserva su calificación personal (1-10) independiente.
 *  - Una película/juego (o cada capítulo de una serie) solo cuenta como completado por el grupo
 *    cuando TODOS los integrantes aceptados lo marcaron como visto/completado.
 *  - Si al menos 1 integrante ya avanzó, se calcula el progreso parcial para la barra visual.
 */
final class CoopProgressService
{
    /**
     * Participantes activos de una lista Co-op: propietario + colaboradores con invitación aceptada.
     *
     * @return Collection<int, User>
     */
    public function activeParticipants(CustomList $list): Collection
    {
        $list->loadMissing(['owner', 'acceptedCollaboratorRecords.user']);

        $users = collect([$list->owner]);

        foreach ($list->acceptedCollaboratorRecords as $record) {
            if ($record->user !== null) {
                $users->push($record->user);
            }
        }

        return $users->unique('id')->values();
    }

    /**
     * Calcula el estado de progreso colectivo para todos los ítems de una lista Co-op
     * usando consultas agrupadas (sin N+1).
     *
     * @return array<int, array<string, mixed>> Indexado por `media_item_id`.
     */
    public function summarizeList(CustomList $list): array
    {
        if (! $list->type->supportsProgressSync()) {
            return [];
        }

        $participants = $this->activeParticipants($list);
        $participantCount = $participants->count();

        if ($participantCount === 0) {
            return [];
        }

        $list->loadMissing(['items.mediaItem']);
        $mediaItems = $list->items->pluck('mediaItem')->filter()->values();

        if ($mediaItems->isEmpty()) {
            return [];
        }

        $participantIds = $participants->pluck('id')->all();
        $mediaIds = $mediaItems->pluck('id')->unique()->values()->all();

        // 1) Todos los trackings de los participantes para los títulos de la lista.
        $trackings = UserMediaTracking::query()
            ->whereIn('user_id', $participantIds)
            ->whereIn('media_item_id', $mediaIds)
            ->get()
            ->groupBy('media_item_id');

        // 2) Para series: episodios regulares vistos por cada participante y conteos por episodio.
        $tvIds = $mediaItems
            ->filter(static fn (MediaItem $item): bool => $item->type->isTv())
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $episodeTotalsByTv = [];
        $episodeWatchCountsByTv = [];
        $memberWatchedByTv = [];

        if ($tvIds !== []) {
            $today = now()->toDateString();

            // Total de episodios regulares emitidos por serie.
            $episodeTotalsByTv = DB::table('episodes')
                ->whereIn('media_item_id', $tvIds)
                ->where('season_number', '>', 0)
                ->where(function ($query) use ($today): void {
                    $query->whereNull('air_date')
                        ->orWhereDate('air_date', '<=', $today);
                })
                ->groupBy('media_item_id')
                ->selectRaw('media_item_id, COUNT(*) AS total')
                ->pluck('total', 'media_item_id')
                ->map(static fn (int|string $v): int => (int) $v)
                ->all();

            // Todos los watches de episodios regulares de los participantes en estas series.
            $watches = DB::table('user_episode_watches as w')
                ->join('episodes as e', 'e.id', '=', 'w.episode_id')
                ->whereIn('w.user_id', $participantIds)
                ->whereIn('w.media_item_id', $tvIds)
                ->where('e.season_number', '>', 0)
                ->get(['w.media_item_id', 'w.episode_id', 'w.user_id']);

            foreach ($watches as $watch) {
                $tvId = (int) $watch->media_item_id;
                $epId = (int) $watch->episode_id;
                $uid = (int) $watch->user_id;

                $episodeWatchCountsByTv[$tvId][$epId][$uid] = true;
                $memberWatchedByTv[$tvId][$uid] = ($memberWatchedByTv[$tvId][$uid] ?? 0) + 1;
            }
        }

        $summary = [];

        foreach ($mediaItems as $item) {
            /** @var Collection<int, UserMediaTracking> $itemTrackings */
            $itemTrackings = ($trackings->get($item->id) ?? collect())->keyBy('user_id');

            if ($item->type->isTv()) {
                $totalEpisodes = max(
                    $episodeTotalsByTv[$item->id] ?? 0,
                    (int) $item->aired_episodes_count,
                );

                $perEpisodeUsers = $episodeWatchCountsByTv[$item->id] ?? [];
                $consensusEpisodes = 0;
                $anyEpisodes = 0;

                foreach ($perEpisodeUsers as $usersWhoWatched) {
                    $watchersCount = count($usersWhoWatched);

                    if ($watchersCount >= 1) {
                        $anyEpisodes++;
                    }

                    if ($watchersCount >= $participantCount) {
                        $consensusEpisodes++;
                    }
                }

                // Si los participantes marcaron la serie completa sin tener episodios cargados en BD.
                $completedTrackingCount = 0;
                $members = [];

                foreach ($participants as $member) {
                    /** @var UserMediaTracking|null $tracking */
                    $tracking = $itemTrackings->get($member->id);
                    $watchedCount = $memberWatchedByTv[$item->id][$member->id] ?? 0;
                    $isDone = $tracking !== null && $tracking->status->isFinished();

                    if ($isDone) {
                        $completedTrackingCount++;
                    }

                    $members[] = [
                        'id' => $member->id,
                        'name' => explode(' ', $member->name)[0],
                        'done' => $totalEpisodes > 0 ? $watchedCount >= $totalEpisodes : $isDone,
                        'watched_count' => $watchedCount,
                        'rating' => $tracking?->rating,
                    ];
                }

                if ($totalEpisodes > 0) {
                    $consensusPercent = (int) min(100, round(($consensusEpisodes / $totalEpisodes) * 100));
                    $partialPercent = (int) min(100, round(($anyEpisodes / $totalEpisodes) * 100));
                    $allCompleted = $consensusEpisodes >= $totalEpisodes;
                    $anyCompleted = $anyEpisodes > 0;
                } else {
                    $consensusPercent = $completedTrackingCount >= $participantCount ? 100 : 0;
                    $partialPercent = (int) round(($completedTrackingCount / $participantCount) * 100);
                    $allCompleted = $completedTrackingCount >= $participantCount;
                    $anyCompleted = $completedTrackingCount > 0;
                }

                $summary[$item->id] = [
                    'kind' => 'tv',
                    'total_participants' => $participantCount,
                    'total_episodes' => $totalEpisodes,
                    'consensus_episodes' => $consensusEpisodes,
                    'any_episodes' => $anyEpisodes,
                    'consensus_percent' => $consensusPercent,
                    'partial_percent' => $partialPercent,
                    'all_completed' => $allCompleted,
                    'any_completed' => $anyCompleted,
                    'members' => $members,
                ];

                continue;
            }

            // Películas y videojuegos: consenso por estado completado.
            $completedByCount = 0;
            $members = [];

            foreach ($participants as $member) {
                /** @var UserMediaTracking|null $tracking */
                $tracking = $itemTrackings->get($member->id);
                $done = $tracking !== null && $tracking->status->isFinished();

                if ($done) {
                    $completedByCount++;
                }

                $members[] = [
                    'id' => $member->id,
                    'name' => explode(' ', $member->name)[0],
                    'done' => $done,
                    'status_label' => $tracking?->status->label() ?? 'Pendiente',
                    'rating' => $tracking?->rating,
                ];
            }

            $allCompleted = $completedByCount >= $participantCount;
            $anyCompleted = $completedByCount > 0;
            $partialPercent = (int) round(($completedByCount / $participantCount) * 100);

            $summary[$item->id] = [
                'kind' => $item->type->value,
                'total_participants' => $participantCount,
                'completed_by_count' => $completedByCount,
                'consensus_percent' => $allCompleted ? 100 : 0,
                'partial_percent' => $partialPercent,
                'all_completed' => $allCompleted,
                'any_completed' => $anyCompleted,
                'members' => $members,
            ];
        }

        return $summary;
    }

    /**
     * Envía una notificación a la campana de todos los demás participantes aceptados de una lista Co-op.
     */
    public function notifyOtherParticipants(
        CustomList $list,
        User $actor,
        string $type,
        string $title,
        string $body,
        ?int $mediaItemId = null,
    ): int {
        if (! $list->type->supportsProgressSync()) {
            return 0;
        }

        $recipients = $this->activeParticipants($list)
            ->reject(static fn (User $user): bool => $user->id === $actor->id)
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $now = now();
        $actionUrl = route('lists.show', $list->id);

        $rows = $recipients->map(static fn (User $recipient): array => [
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'custom_list_id' => $list->id,
            'media_item_id' => $mediaItemId,
            'type' => $type,
            'title' => mb_substr($title, 0, 160),
            'body' => mb_substr($body, 0, 500),
            'action_url' => $actionUrl,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        UserNotification::query()->insert($rows);

        return count($rows);
    }

    /**
     * Crea una invitación pendiente en `custom_list_collaborators` y dispara alerta a la campana del invitado.
     */
    public function inviteCollaborator(CustomList $list, User $inviter, User $invitee, \App\Enums\CollaboratorRole $role = \App\Enums\CollaboratorRole::Editor): CustomListCollaborator
    {
        $record = $list->collaboratorRecords()->create([
            'user_id' => $invitee->id,
            'role' => $role,
            'status' => CustomListCollaborator::STATUS_PENDING,
            'invited_by' => $inviter->id,
        ]);

        UserNotification::query()->create([
            'user_id' => $invitee->id,
            'actor_id' => $inviter->id,
            'custom_list_id' => $list->id,
            'type' => UserNotification::TYPE_COOP_INVITATION,
            'title' => 'Invitación a lista compartida',
            'body' => "{$inviter->name} te invitó a la lista compartida «{$list->name}». Confirma para activarla.",
            'action_url' => route('lists.index'),
        ]);

        return $record;
    }
}
