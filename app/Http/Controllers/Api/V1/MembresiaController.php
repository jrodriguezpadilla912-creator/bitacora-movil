<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembresiaResource;
use App\Http\Resources\PlanMembresiaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembresiaController extends Controller
{
    /** Membresía actual, historial y planes que ofrece la refaccionaria. */
    public function show(Request $request): JsonResponse
    {
        $cliente = $request->user();

        return response()->json([
            'actual' => $cliente->membresiaActiva ? new MembresiaResource($cliente->membresiaActiva->load('plan')) : null,
            'historial' => MembresiaResource::collection($cliente->membresias()->with('plan')->latest('fecha_inicio')->limit(20)->get()),
            'planes_disponibles' => PlanMembresiaResource::collection(
                $cliente->negocio->planesMembresia()->where('activo', true)->orderBy('orden')->get()
            ),
            'como_contratar' => 'Pide tu membresía en el mostrador o al terminar tu próximo servicio.',
        ]);
    }
}
