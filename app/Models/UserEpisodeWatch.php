<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro inmutable de episodio visto (uno por usuario y episodio).
 *
 * @property int $id
 * @property int $user_id
 * @property int $media_item_id
 * @property int $episode_id
 * @property Carbon|null $watched_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read MediaItem $mediaItem
 * @property-read Episode $episode
 *
 * @method static Builder|UserEpisodeWatch forSeries(int|MediaItem $mediaItem, int|User $user)
 */
final class UserEpisodeWatch extends Model
{
    use HasFactory;

    protected $table = 'user_episode_watches';

    protected $fillable = [
        'user_id',
        'media_item_id',
        'episode_id',
        'watched_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'media_item_id' => 'integer',
            'episode_id' => 'integer',
            'watched_at' => 'datetime',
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

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class, 'episode_id');
    }

    /**
     * Vistos de una serie concreta por un usuario concreto.
     */
    public function scopeForSeries(Builder $query, int|MediaItem $mediaItem, int|User $user): Builder
    {
        $mediaItemId = $mediaItem instanceof MediaItem ? $mediaItem->id : $mediaItem;
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('media_item_id', $mediaItemId)
            ->where('user_id', $userId);
    }
}
