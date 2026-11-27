<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MetodoPago: string implements HasLabel
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case Tarjeta = 'tarjeta';
    case Deposito = 'deposito';
    case Linea = 'en_linea'; // Pasarela de pago (Stripe, Mercado Pago, etc.), pendiente de definir.

    public function getLabel(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::Tarjeta => 'Tarjeta',
            self::Deposito => 'Depósito bancario',
            self::Linea => 'Pago en línea',
        };
    }
}
