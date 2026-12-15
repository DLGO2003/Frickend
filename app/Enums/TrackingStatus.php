<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estados de seguimiento de un medio para un usuario.
 */
enum TrackingStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case UpToDate = 'up_to_date';
    case Completed = 'completed';
    case Completed100 = 'completed_100';
    case Paused = 'paused';
    case Dropped = 'dropped';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planificado',
            self::InProgress => 'En curso',
            self::UpToDate => 'Al día',
            self::Completed => 'Completado',
            self::Completed100 => 'Completado 100%',
            self::Paused => 'En pausa',
            self::Dropped => 'Abandonado',
            self::Dismissed => 'Descartado',
        };
    }

    /**
     * Clase de color Tailwind para los badges de UI.
     */
    public function color(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-500/15 text-slate-300 ring-slate-500/30',
            self::InProgress => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
            self::UpToDate => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
            self::Completed => 'bg-violet-500/15 text-violet-300 ring-violet-500/30',
            self::Completed100 => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
            self::Paused => 'bg-orange-500/15 text-orange-300 ring-orange-500/30',
            self::Dropped => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
            self::Dismissed => 'bg-zinc-500/15 text-zinc-400 ring-zinc-500/30',
        };
    }

    /**
     * Estados que alimentan la fila "Continuar viendo / jugando".
     */
    public function isContinueCandidate(): bool
    {
        return $this === self::InProgress || $this === self::UpToDate;
    }

    /**
     * El progreso ha alcanzado su techo (historia principal o platino).
     */
    public function isFinished(): bool
    {
        return $this === self::Completed || $this === self::Completed100;
    }

    /**
     * El usuario detuvo la actividad sin cerrar el medio.
     */
    public function isSuspended(): bool
    {
        return $this === self::Paused || $this === self::Dropped;
    }

    /**
     * Descartado en el Modo Ráfaga: no debe volver a mostrarse al usuario.
     */
    public function isDismissed(): bool
    {
        return $this === self::Dismissed;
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
