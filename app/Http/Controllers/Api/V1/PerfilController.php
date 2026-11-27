<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarPerfilRequest;
use App\Http\Resources\ClienteResource;
use App\Http\Resources\NegocioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    /** Pantalla de inicio de la app: quién soy, de qué negocio, membresía y puntos. */
    public function show(Request $request): JsonResponse
    {
        $cliente = $request->user()->load(['negocio.horarios', 'membresiaActiva.plan']);

        return response()->json([
            'cliente' => new ClienteResource($cliente),
            'negocio' => new NegocioResource($cliente->negocio),
        ]);
    }

    public function update(ActualizarPerfilRequest $request): ClienteResource
    {
        $cliente = $request->user();
        $cliente->update($request->safe()->except('password_actual', 'password_confirmation'));

        return new ClienteResource($cliente->load('membresiaActiva.plan'));
    }
}
