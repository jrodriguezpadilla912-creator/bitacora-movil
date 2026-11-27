<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AvisoResource;
use App\Models\Aviso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bandeja de avisos del cliente en la app.
 */
class AvisoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cliente = $request->user();
        $avisos = $cliente->avisos()->latest()->paginate(30);

        return response()->json([
            'no_leidos' => $cliente->avisos()->whereNull('leido_en')->count(),
            'avisos' => AvisoResource::collection($avisos)->response()->getData(true),
        ]);
    }

    public function leer(Request $request, Aviso $aviso): AvisoResource
    {
        abort_unless($aviso->cliente_id === $request->user()->id, 404);

        $aviso->leido_en ??= now();
        $aviso->save();

        return new AvisoResource($aviso);
    }

    public function leerTodos(Request $request): JsonResponse
    {
        $request->user()->avisos()->whereNull('leido_en')->update(['leido_en' => now()]);

        return response()->json(['no_leidos' => 0]);
    }
}
