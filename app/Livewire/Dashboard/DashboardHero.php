<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\TrackingStatus;
use App\Models\UserMediaTracking;
use App\Services\Stats\StatsService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Carrusel cinematográfico de toda la biblioteca del usuario + Resumen de estadísticas.
 */
final class DashboardHero extends Component
{
    private const int MAX_SLIDES = 25;

    #[On('tracking-updated')]
    public function refreshHero(): void
    {
        // Livewire re-renderiza con las estadísticas y los slides actualizados.
    }

    public function render(): View
    {
        $user = auth()->user();
        $statsService = app(StatsService::class);
        $stats = $statsService->lifetimeStats($user);

        $slides = UserMediaTracking::query()
            ->forUser($user)
            ->where('status', '!=', TrackingStatus::Dismissed->value)
            ->with('mediaItem')
            ->orderByDesc('last_interacted_at')
            ->limit(self::MAX_SLIDES)
            ->get()
            ->map(static function (UserMediaTracking $tracking): array {
                $item = $tracking->mediaItem;
                $poster = $item->effectivePosterPath($tracking->custom_poster_path);

                return [
                    'media_item_id' => $item->id,
                    'type' => $item->type->value,
                    'type_label' => $item->type->label(),
                    'is_tv' => $item->type->isTv(),
                    'title' => $item->title,
                    'release_year' => $item->release_year,
                    'genres' => array_slice(
                        array_values(array_filter(array_map('strval', (array) ($item->metadata['genres'] ?? [])))),
                        0,
                        3,
                    ),
                    'overview' => is_string($item->metadata['overview'] ?? null) && trim($item->metadata['overview']) !== ''
                        ? trim($item->metadata['overview'])
                        : null,
                    'poster' => $poster,
                    'backdrop' => $item->backdrop_path ?? $poster,
                    'glow' => $item->glowColor(),
                    'status_label' => $tracking->status->label(),
                    'status_color' => $tracking->status->color(),
                    'rating' => $tracking->rating,
                    'progress' => $tracking->progressValue(),
                ];
            })
            ->values()
            ->all();

        return view('livewire.dashboard.dashboard-hero', [
            'user' => $user,
            'stats' => $stats,
            'totalTimeLabel' => $statsService->formatMinutes($stats->totalMinutes),
            'slides' => $slides,
        ]);
    }
}
