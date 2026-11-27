<?php

namespace App\Filament\Negocio\Concerns;

use App\Filament\Negocio\Pages\Planes;
use App\Models\Negocio;
use Filament\Facades\Filament;

/**
 * Para recursos del panel del negocio cuyo número está limitado por el plan contratado.
 * El recurso define `protected static string $recursoDelPlan` (empleados, servicios, clientes).
 */
trait LimitadoPorPlan
{
    public static function canCreate(): bool
    {
        $negocio = Filament::getTenant();

        return $negocio instanceof Negocio && $negocio->disponibles(static::$recursoDelPlan) !== 0;
    }

    /**
     * Texto bajo el título del listado que explica cuántos quedan o por qué no se puede agregar.
     */
    public static function avisoDeLimite(): ?string
    {
        $negocio = Filament::getTenant();

        if (! $negocio instanceof Negocio) {
            return null;
        }

        $disponibles = $negocio->disponibles(static::$recursoDelPlan);

        return match (true) {
            ! $negocio->suscripcionActiva()->exists() => 'Necesitas un plan activo para agregar '.static::$recursoDelPlan.'. Contrátalo en "Planes".',
            $disponibles === null => null,
            $disponibles === 0 => 'Llegaste al límite de tu plan. Cambia a un plan mayor en "Planes" para agregar más.',
            default => "Tu plan te permite agregar {$disponibles} más.",
        };
    }

    public static function urlPlanes(): string
    {
        return Planes::getUrl();
    }
}
