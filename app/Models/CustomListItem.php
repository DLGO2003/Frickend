<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $custom_list_id
 * @property int $media_item_id
 * @property int|null $season_number
 * @property int $position
 * @property int|null $added_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read CustomList $customList
 * @property-read MediaItem $mediaItem
 * @property-read User|null $addedBy
 *
 * @method static Builder|CustomListItem ordered()
 * @method static Builder|CustomListItem forSeason(int $seasonNumber)
 */
final class CustomListItem extends Model
{
    use HasFactory;

    protected $table = 'custom_list_items';

    protected $fillable = [
        'custom_list_id',
        'media_item_id',
        'season_number',
        'position',
        'added_by',
    ];

    protected function casts(): array
    {
        return [
            'custom_list_id' => 'integer',
            'media_item_id' => 'integer',
            'season_number' => 'integer',
            'position' => 'integer',
            'added_by' => 'integer',
        ];
    }

    public function customList(): BelongsTo
    {
        return $this->belongsTo(CustomList::class);
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Orden cronológico de la saga.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * Entradas de una temporada concreta dentro de una saga.
     */
    public function scopeForSeason(Builder $query, int $seasonNumber): Builder
    {
        return $query->where('season_number', $seasonNumber);
    }
}
