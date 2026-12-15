<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaType;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property MediaType $type
 * @property string $external_id
 * @property string $title
 * @property int|null $release_year
 * @property Carbon|null $release_date
 * @property string|null $poster_path
 * @property string|null $backdrop_path
 * @property string $dominant_color
 * @property int|null $total_runtime_min
 * @property int $aired_episodes_count
 * @property string|null $series_status
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $last_synced_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Season> $seasons
 * @property-read Collection<int, Episode> $episodes
 * @property-read Collection<int, UserMediaTracking> $trackings
 * @property-read Collection<int, UserEpisodeWatch> $episodeWatches
 * @property-read Collection<int, User> $trackers
 * @property-read Collection<int, Genre> $genres
 *
 * @method static Builder|MediaItem ofType(MediaType $type)
 * @method static Builder|MediaItem search(string $term)
 * @method static Builder|MediaItem stale(int $maxAgeInHours = 24)
 * @method static Builder|MediaItem releasingBetween(DateTimeInterface $from, DateTimeInterface $to)
 */
final class MediaItem extends Model
{
    use HasFactory;

    /**
     * Color de respaldo para el Ambient Glow.
     */
    public const string DEFAULT_GLOW_COLOR = '#1e293b';

    protected $table = 'media_items';

    /**
     * Defaults en memoria para instancias nuevas (MySQL no los hidrata en el modelo).
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'dominant_color' => self::DEFAULT_GLOW_COLOR,
    ];

    protected $fillable = [
        'type',
        'external_id',
        'title',
        'release_year',
        'release_date',
        'poster_path',
        'backdrop_path',
        'dominant_color',
        'total_runtime_min',
        'aired_episodes_count',
        'series_status',
        'metadata',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'release_year' => 'integer',
            'release_date' => 'date',
            'total_runtime_min' => 'integer',
            'aired_episodes_count' => 'integer',
            'metadata' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static function (MediaItem $item): void {
            if ($item->wasRecentlyCreated) {
                $genres = (array) ($item->metadata['genres'] ?? []);

                if ($genres !== []) {
                    $item->syncGenresFromMetadata();
                }

                return;
            }

            if ($item->wasChanged('metadata')) {
                $item->syncGenresFromMetadata();
            }
        });
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'genre_media_item')->orderBy('name');
    }

    /**
     * Sincroniza la relación normalizada `genres` a partir de `metadata['genres']`.
     */
    public function syncGenresFromMetadata(): void
    {
        $raw = $this->metadata['genres'] ?? [];

        if (! is_array($raw)) {
            $this->genres()->sync([]);

            return;
        }

        $names = array_values(array_unique(array_filter(array_map(
            static fn (mixed $g): string => mb_substr(trim((string) $g), 0, 80),
            $raw,
        ))));

        if ($names === []) {
            $this->genres()->sync([]);

            return;
        }

        $slugMap = [];

        foreach ($names as $name) {
            $slug = Str::slug($name);
            $slugMap[$name] = $slug !== '' ? $slug : 'genre-' . md5($name);
        }

        $existing = Genre::query()
            ->whereIn('name', $names)
            ->orWhereIn('slug', array_values($slugMap))
            ->get(['id', 'name', 'slug']);

        $idsByName = [];
        $idsBySlug = [];

        foreach ($existing as $genre) {
            $idsByName[$genre->name] = $genre->id;
            $idsBySlug[$genre->slug] = $genre->id;
        }

        $genreIds = [];

        foreach ($names as $name) {
            $slug = $slugMap[$name];

            if (isset($idsByName[$name])) {
                $genreIds[] = $idsByName[$name];

                continue;
            }

            if (isset($idsBySlug[$slug])) {
                $genreIds[] = $idsBySlug[$slug];

                continue;
            }

            $created = Genre::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );

            $idsByName[$name] = $created->id;
            $idsBySlug[$slug] = $created->id;
            $genreIds[] = $created->id;
        }

        $this->genres()->sync(array_values(array_unique($genreIds)));
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class)->orderBy('season_number');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)
            ->orderBy('season_number')
            ->orderBy('episode_number');
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(UserMediaTracking::class);
    }

    public function episodeWatches(): HasMany
    {
        return $this->hasMany(UserEpisodeWatch::class);
    }

    /**
     * Usuarios que están siguiendo este medio.
     */
    public function trackers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_media_tracking')
            ->withPivot([
                'status',
                'progress_percent',
                'current_season',
                'current_episode',
                'hours_played',
                'last_interacted_at',
            ])
            ->withTimestamps();
    }

    /**
     * Restringe a un tipo de medio concreto.
     */
    public function scopeOfType(Builder $query, MediaType $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Búsqueda difusa por título (los comodines de LIKE se escapan).
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $escaped = addcslashes(trim($term), '%_\\');

        return $query->where('title', 'like', "%{$escaped}%");
    }

    /**
     * Registros cuya caché local está vencida (o nunca sincronizados).
     */
    public function scopeStale(Builder $query, int $maxAgeInHours = 24): Builder
    {
        return $query->where(function (Builder $nested) use ($maxAgeInHours): void {
            $nested->whereNull('last_synced_at')
                ->orWhere('last_synced_at', '<', Carbon::now()->subHours($maxAgeInHours));
        });
    }

    /**
     * Títulos con estreno dentro de un rango de fechas (Radar Semanal).
     */
    public function scopeReleasingBetween(Builder $query, DateTimeInterface $from, DateTimeInterface $to): Builder
    {
        return $query->whereBetween('release_date', [
            Carbon::instance($from)->toDateString(),
            Carbon::instance($to)->toDateString(),
        ]);
    }

    /**
     * Duración total estimada en minutos (película) o por episodio (serie).
     */
    public function runtimeMinutes(): ?int
    {
        return $this->total_runtime_min;
    }

    /**
     * La serie sigue en emisión: clave para decidir `up_to_date` frente a
     * `completed`. Un estado desconocido se conservadora: se da por en emisión.
     */
    public function isStillAiring(): bool
    {
        return $this->type->isTv()
            && ! in_array($this->series_status, ['Ended', 'Canceled'], true);
    }

    /**
     * Portada efectiva: carátula alternativa del usuario si existe, si no la del proveedor.
     */
    public function effectivePosterPath(?string $customPosterPath = null): ?string
    {
        return $customPosterPath ?? $this->poster_path;
    }

    /**
     * Color ambient glow: hex de 7 caracteres siempre utilizable en CSS.
     */
    public function glowColor(): string
    {
        $color = $this->dominant_color;

        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1
            ? $color
            : self::DEFAULT_GLOW_COLOR;
    }
}
