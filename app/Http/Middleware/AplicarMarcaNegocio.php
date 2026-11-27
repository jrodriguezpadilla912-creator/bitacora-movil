<?php

namespace App\Http\Middleware;

use App\Models\Negocio;
use Closure;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pinta el panel del negocio con su color principal (branding por tenant).
 */
class AplicarMarcaNegocio
{
    public function handle(Request $request, Closure $next): Response
    {
        $negocio = Filament::getTenant();

        if ($negocio instanceof Negocio && $negocio->color_primario) {
            try {
                FilamentColor::register(['primary' => Color::hex($negocio->color_primario)]);
            } catch (Throwable) {
                // Color inválido: se queda el color de la plataforma.
            }
        }

        return $next($request);
    }
}
