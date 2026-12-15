<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipos de medio soportados por la plataforma.
 */
enum MediaType: string
{
    case Movie = 'movie';
    case Tv = 'tv';
    case Game = 'game';

    public function label(): string
    {
        return match ($this) {
            self::Movie => 'Película',
            self::Tv => 'Serie',
            self::Game => 'Videojuego',
        };
    }

    public function isMovie(): bool
    {
        return $this === self::Movie;
    }

    public function isTv(): bool
    {
        return $this === self::Tv;
    }

    public function isGame(): bool
    {
        return $this === self::Game;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
