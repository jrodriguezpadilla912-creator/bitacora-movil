<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoMembresia: string implements HasColor, HasLabel
{
    case Activa = 'activa';
    case Programada = 'programada'; // renovación pagada que empieza cuando termine la actual
    case Vencida = 'vencida';
    case Cancelada = 'cancelada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Activa => 'Activa',
            self::Programada => 'Programada',
            self::Vencida => 'Vencida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Activa => 'success',
            self::Programada => 'info',
            self::Vencida => 'gray',
            self::Cancelada => 'danger',
        };
    }
}
