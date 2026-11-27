<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EstadoCita: string implements HasColor, HasIcon, HasLabel
{
    case Pendiente = 'pendiente';     // la pidió el cliente desde la app; el taller debe confirmarla
    case Confirmada = 'confirmada';
    case EnServicio = 'en_servicio';  // la unidad está en el taller
    case Terminada = 'terminada';     // cuenta como visita y suma puntos
    case Cancelada = 'cancelada';
    case NoAsistio = 'no_asistio';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendiente => 'Por confirmar',
            self::Confirmada => 'Confirmada',
            self::EnServicio => 'En servicio',
            self::Terminada => 'Terminada',
            self::Cancelada => 'Cancelada',
            self::NoAsistio => 'No asistió',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Confirmada => 'info',
            self::EnServicio => 'primary',
            self::Terminada => 'success',
            self::Cancelada, self::NoAsistio => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pendiente => 'heroicon-o-clock',
            self::Confirmada => 'heroicon-o-check-circle',
            self::EnServicio => 'heroicon-o-wrench-screwdriver',
            self::Terminada => 'heroicon-o-check-badge',
            self::Cancelada => 'heroicon-o-x-circle',
            self::NoAsistio => 'heroicon-o-user-minus',
        };
    }

    /** Estados que ocupan lugar en la agenda (bloquean el horario del mecánico). */
    public static function ocupanAgenda(): array
    {
        return [self::Pendiente, self::Confirmada, self::EnServicio, self::Terminada];
    }

    /** Estados en los que la cita todavía se puede cancelar. */
    public function esCancelable(): bool
    {
        return in_array($this, [self::Pendiente, self::Confirmada], true);
    }
}
