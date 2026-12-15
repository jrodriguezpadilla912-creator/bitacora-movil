<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RefaccionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RefaccionController extends Controller
{
    /**
     * Catálogo de refacciones de la tienda.
     * GET /refacciones?buscar=balata&categoria=Frenos
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'string', 'max:100'],
        ]);

        $catalogo = $request->user()->negocio->refacciones()->where('activo', true);

        $refacciones = (clone $catalogo)
            ->when($filtros['buscar'] ?? null, fn ($query, string $buscar) => $query->where(fn ($query) => $query
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('numero_parte', 'like', "%{$buscar}%")
                ->orWhere('marca', 'like', "%{$buscar}%")))
            ->when($filtros['categoria'] ?? null, fn ($query, string $categoria) => $query->where('categoria', $categoria))
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->limit(200)
            ->get();

        return RefaccionResource::collection($refacciones)->additional([
            'categorias' => $catalogo->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria'),
        ]);
    }
}
