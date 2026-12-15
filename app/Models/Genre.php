<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Género normalizado compartido entre películas, series y videojuegos.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, MediaItem> $mediaItems
 */
final class Genre extends Model
{
    protected $table = 'genres';

    protected $fillable = [
        'name',
        'slug',
    ];

    public function mediaItems(): BelongsToMany
    {
        return $this->belongsToMany(MediaItem::class, 'genre_media_item');
    }
}
