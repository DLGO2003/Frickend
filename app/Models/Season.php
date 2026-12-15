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
 * @property int $season_number
 * @property string|null $name
 * @property int $episode_count
 * @property Carbon|null $air_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MediaItem $mediaItem
 * @property-read Collection<int, Episode> $episodes
 *
 * @method static Builder|Season specials()
 * @method static Builder|Season regular()
 */
final class Season extends Model
{
    use HasFactory;

    protected $table = 'seasons';

    protected $fillable = [
        'media_item_id',
        'season_number',
        'name',
        'episode_count',
        'air_date',
    ];

    protected function casts(): array
    {
        return [
            'media_item_id' => 'integer',
            'season_number' => 'integer',
            'episode_count' => 'integer',
            'air_date' => 'date',
        ];
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class, 'season_id')
            ->orderBy('episode_number');
    }

    /**
     * Temporada 0: especiales, nunca cuentan para el progreso.
     */
    public function scopeSpecials(Builder $query): Builder
    {
        return $query->where('season_number', 0);
    }

    /**
     * Temporadas regulares (1..n) que sí computan progreso.
     */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('season_number', '>', 0);
    }

    public function isSpecial(): bool
    {
        return $this->season_number === 0;
    }
}
