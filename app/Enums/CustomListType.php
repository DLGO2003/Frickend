<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipos de lista personalizada.
 */
enum CustomListType: string
{
    case Standard = 'standard';
    case ChronologicalSaga = 'chronological_saga';
    case Coop = 'coop';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Lista estándar',
            self::ChronologicalSaga => 'Saga cronológica',
            self::Coop => 'Lista compartida',
        };
    }

    /**
     * Solo las sagas ordenan por fecha cronológica del universo (campo `position`).
     */
    public function usesChronologicalOrder(): bool
    {
        return $this === self::ChronologicalSaga;
    }

    /**
     * Sagas y listas compartidas (Co-op) permiten reordenar títulos manualmente (`position`).
     */
    public function supportsManualOrder(): bool
    {
        return $this === self::ChronologicalSaga || $this === self::Coop;
    }

    /**
     * Solo las listas co-op propagan progreso entre colaboradores.
     */
    public function supportsProgressSync(): bool
    {
        return $this === self::Coop;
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
