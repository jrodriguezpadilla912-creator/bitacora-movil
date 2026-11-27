<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NegocioResource;
use App\Models\Negocio;

/**
 * Público: la app consulta el código que escribe el cliente para mostrar
 * la marca del negocio antes de iniciar sesión.
 */
class NegocioController extends Controller
{
    public function show(Negocio $negocio): NegocioResource
    {
        abort_unless($negocio->activo, 404);

        return new NegocioResource($negocio->load('horarios'));
    }
}
