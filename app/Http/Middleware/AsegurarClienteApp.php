<?php

namespace App\Http\Middleware;

use App\Models\Cliente;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rutas de la app móvil: el token debe ser de un cliente activo
 * cuyo negocio siga activo y con su plan de la plataforma vigente.
 */
class AsegurarClienteApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $cliente = $request->user();

        if (! $cliente instanceof Cliente) {
            return response()->json(['message' => 'Esta sesión no es de un cliente de la app.'], 403);
        }

        if (! $cliente->activo) {
            return response()->json(['message' => 'Tu cuenta está desactivada. Comunícate con la refaccionaria.', 'motivo' => 'cliente_inactivo'], 403);
        }

        if (! $cliente->negocio->disponibleEnApp()) {
            return response()->json(['message' => 'La app de esta refaccionaria no está disponible por el momento.', 'motivo' => 'negocio_no_disponible'], 403);
        }

        return $next($request);
    }
}
