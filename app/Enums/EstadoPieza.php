<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Situación de una refacción dentro de una cita.
 */
enum EstadoPieza: string implements HasColor, HasLabel
{
    case PorApartar = 'por_apartar';       // la cita aún no se confirma
    case Apartada = 'apartada';            // se descontó de la existencia y está lista para el servicio
    case SobrePedido = 'sobre_pedido';     // no alcanzó la existencia: hay que conseguirla
    case LaTraeCliente = 'la_trae_cliente';
    case Liberada = 'liberada';            // la cita se canceló: lo apartado regresó al inventario

    public function getLabel(): string
    {
        return match ($this) {
            self::PorApartar => 'Por apartar',
            self::Apartada => 'Apartada',
            self::SobrePedido => 'Sobre pedido',
            self::LaTraeCliente => 'La trae el cliente',
            self::Liberada => 'Liberada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PorApartar => 'warning',
            self::Apartada => 'success',
            self::SobrePedido => 'danger',
            self::LaTraeCliente, self::Liberada => 'gray',
        };
    }

    /** La pieza se cobra en la cita (no la trae el cliente). */
    public function seCobra(): bool
    {
        return $this !== self::LaTraeCliente;
    }
}
