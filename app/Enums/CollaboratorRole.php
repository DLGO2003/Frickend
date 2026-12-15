<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rol de un colaborador invitado sobre una lista ajena.
 */
enum CollaboratorRole: string
{
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Editor => 'Editor',
            self::Viewer => 'Solo lectura',
        };
    }

    public function canEdit(): bool
    {
        return $this === self::Editor;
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
