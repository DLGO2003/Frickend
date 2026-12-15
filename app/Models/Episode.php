<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $media_item_id
 * @property int $season_id
 * @property int $season_number
 * @property int $episode_number
 * @property string|null $title
 * @property Carbon|null $air_date
 * @property int|null $runtime_min
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MediaItem $mediaItem
 * @property-read Season $season
 * @property-read Collection<int, UserEpisodeWatch> $watches
 *
 * @method static Builder|Episode aired()
 * @method static Builder|Episode countable()
 */
final class Episode extends Model
{
    use HasFactory;

    protected $table = 'episodes';

    protected $fillable = [
        'media_item_id',
        'season_id',
        'season_number',
        'episode_number',
        'title',
        'air_date',
        'runtime_min',
    ];

    protected function casts(): array
    {
        return [
            'media_item_id' => 'integer',
            'season_id' => 'integer',
            'season_number' => 'integer',
            'episode_number' => 'integer',
            'air_date' => 'date',
            'runtime_min' => 'integer',
        ];
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class, 'season_id');
    }

    public function watches(): HasMany
    {
        return $this->hasMany(UserEpisodeWatch::class, 'episode_id');
    }

    /**
     * Episodios ya emitidos (fecha conocida y no futura).
     */
    public function scopeAired(Builder $query): Builder
    {
        return $query->whereNotNull('air_date')
            ->whereDate('air_date', '<=', Carbon::now());
    }

    /**
     * Excluye la temporada 0 (especiales) del cómputo de progreso.
     */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where('season_number', '>', 0);
    }

    /**
     * Clave externa legible: S02E05.
     */
    public function code(): string
    {
        return sprintf('S%02dE%02d', $this->season_number, $this->episode_number);
    }
}
