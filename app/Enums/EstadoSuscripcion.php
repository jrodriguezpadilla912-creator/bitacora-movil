<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoSuscripcion: string implements HasColor, HasLabel
{
    case Pendiente = 'pendiente';   // Contratada, esperando pago.
    case Activa = 'activa';         // Pagada y vigente: el POS funciona.
    case Vencida = 'vencida';       // Pasó la fecha de fin sin renovar.
    case Suspendida = 'suspendida'; // Bloqueada manualmente por el administrador.
    case Cancelada = 'cancelada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de pago',
            self::Activa => 'Activa',
            self::Vencida => 'Vencida',
            self::Suspendida => 'Suspendida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Activa => 'success',
            self::Vencida => 'gray',
            self::Suspendida, self::Cancelada => 'danger',
        };
    }
}
