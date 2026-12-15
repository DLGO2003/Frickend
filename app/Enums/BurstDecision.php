<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Decisiones del Modo Ráfaga (calibración rápida con teclado).
 */
enum BurstDecision: string
{
    case Complete = 'complete';
    case Plan = 'plan';
    case Dismiss = 'dismiss';

    /**
     * Estado de seguimiento que produce la decisión.
     */
    public function toStatus(): TrackingStatus
    {
        return match ($this) {
            self::Complete => TrackingStatus::Completed,
            self::Plan => TrackingStatus::Planned,
            self::Dismiss => TrackingStatus::Dismissed,
        };
    }

    /**
     * Tecla de atajo para la UI (Alpine.js @keydown.window).
     */
    public function keyboardKey(): string
    {
        return match ($this) {
            self::Complete => 'ArrowRight',
            self::Plan => 'ArrowUp',
            self::Dismiss => 'ArrowLeft',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Complete => 'Completado',
            self::Plan => 'Guardar para luego',
            self::Dismiss => 'No volver a mostrar',
        };
    }
}
