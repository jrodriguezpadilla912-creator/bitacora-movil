<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovimientoPuntosResource;
use App\Services\PuntosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PuntosController extends Controller
{
    /** Saldo de puntos y bitácora de movimientos. */
    public function index(Request $request, PuntosService $puntos): JsonResponse
    {
        $cliente = $request->user();
        $movimientos = $cliente->movimientosPuntos()->latest()->paginate(30);

        return response()->json([
            'saldo' => $cliente->saldoPuntos(),
            'puntos_por_visita' => $puntos->puntosPorVisita($cliente),
            'movimientos' => MovimientoPuntosResource::collection($movimientos)->response()->getData(true),
        ]);
    }
}
