<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoPago: string implements HasColor, HasLabel
{
    case Pendiente = 'pendiente';
    case Pagado = 'pagado';
    case Rechazado = 'rechazado';
    case Reembolsado = 'reembolsado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Pagado => 'Pagado',
            self::Rechazado => 'Rechazado',
            self::Reembolsado => 'Reembolsado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Pagado => 'success',
            self::Rechazado => 'danger',
            self::Reembolsado => 'gray',
        };
    }
}
