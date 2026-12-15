<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MediaType;

/**
 * Resultado normalizado de búsqueda en un proveedor de catálogo externo.
 */
final readonly class CatalogSearchResult
{
    public function __construct(
        public MediaType $type,
        public string $externalId,
        public string $title,
        public ?int $releaseYear,
        public ?string $posterUrl,
        public ?string $backdropUrl,
        public ?string $overview,
        public float $popularity,
        public string $source,
        public ?string $releaseDate = null,
    ) {
    }

    /**
     * Reconstruye el resultado desde su forma serializable (props Livewire).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: MediaType::from((string) $data['type']),
            externalId: (string) $data['external_id'],
            title: (string) $data['title'],
            releaseYear: isset($data['release_year']) ? (int) $data['release_year'] : null,
            posterUrl: isset($data['poster_url']) ? (string) $data['poster_url'] : null,
            backdropUrl: isset($data['backdrop_url']) ? (string) $data['backdrop_url'] : null,
            overview: isset($data['overview']) ? (string) $data['overview'] : null,
            popularity: (float) ($data['popularity'] ?? 0.0),
            source: (string) ($data['source'] ?? 'desconocido'),
            releaseDate: isset($data['release_date']) ? (string) $data['release_date'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'external_id' => $this->externalId,
            'title' => $this->title,
            'release_year' => $this->releaseYear,
            'poster_url' => $this->posterUrl,
            'backdrop_url' => $this->backdropUrl,
            'overview' => $this->overview,
            'popularity' => $this->popularity,
            'source' => $this->source,
            'release_date' => $this->releaseDate,
        ];
    }
}
