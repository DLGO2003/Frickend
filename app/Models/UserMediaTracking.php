<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrackingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Progreso desnormalizado por usuario y medio: la tabla caliente de lectura.
 *
 * @property int $id
 * @property int $user_id
 * @property int $media_item_id
 * @property TrackingStatus $status
 * @property string $progress_percent
 * @property int $current_season
 * @property int $current_episode
 * @property string $hours_played
 * @property int $minutes_consumed
 * @property string|null $platform_used
 * @property int|null $rating
 * @property int $rewatch_count
 * @property string|null $custom_poster_path
 * @property string|null $context_note
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $last_interacted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read MediaItem $mediaItem
 * @property-read Collection<int, UserEpisodeWatch> $episodeWatches
 *
 * @method static Builder|UserMediaTracking forUser(int|User $user)
 * @method static Builder|UserMediaTracking withStatus(TrackingStatus ...$statuses)
 * @method static Builder|UserMediaTracking continueWatching()
 */
final class UserMediaTracking extends Model
{
    use HasFactory;

    protected $table = 'user_media_tracking';

    protected $fillable = [
        'user_id',
        'media_item_id',
        'status',
        'progress_percent',
        'current_season',
        'current_episode',
        'hours_played',
        'minutes_consumed',
        'platform_used',
        'rating',
        'rewatch_count',
        'custom_poster_path',
        'context_note',
        'started_at',
        'completed_at',
        'last_interacted_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'media_item_id' => 'integer',
            'status' => TrackingStatus::class,
            'progress_percent' => 'decimal:2',
            'current_season' => 'integer',
            'current_episode' => 'integer',
            'hours_played' => 'decimal:1',
            'minutes_consumed' => 'integer',
            'rating' => 'integer',
            'rewatch_count' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_interacted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    /**
     * Episodios vistos por este usuario en este medio.
     */
    public function episodeWatches(): HasMany
    {
        return $this->hasMany(UserEpisodeWatch::class, 'media_item_id', 'media_item_id')
            ->where('user_episode_watches.user_id', $this->user_id);
    }

    public function scopeForUser(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopeWithStatus(Builder $query, TrackingStatus ...$statuses): Builder
    {
        $values = array_map(
            static fn (TrackingStatus $status): string => $status->value,
            $statuses,
        );

        return $query->whereIn('status', $values);
    }

    /**
     * Fuente de la fila "Continuar viendo / jugando", ya ordenada.
     */
    public function scopeContinueWatching(Builder $query): Builder
    {
        return $query->withStatus(
            TrackingStatus::InProgress,
            TrackingStatus::UpToDate,
        )->orderByDesc('last_interacted_at');
    }

    public function scopeRecentlyInteracted(Builder $query, int $days = 30): Builder
    {
        return $query->where('last_interacted_at', '>=', Carbon::now()->subDays($days))
            ->orderByDesc('last_interacted_at');
    }

    public function isFinished(): bool
    {
        return $this->status->isFinished();
    }

    /**
     * Existe una nota de retorno pendiente (Pausa Inteligente).
     */
    public function hasContextNote(): bool
    {
        return $this->context_note !== null && trim($this->context_note) !== '';
    }

    /**
     * Progreso como float 0-100 listo para la UI.
     */
    public function progressValue(): float
    {
        return (float) $this->progress_percent;
    }

    /**
     * Horas jugadas como float (solo aplica a videojuegos).
     */
    public function hoursPlayedValue(): float
    {
        return (float) $this->hours_played;
    }
}
