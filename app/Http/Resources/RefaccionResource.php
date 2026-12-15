<?php

namespace App\Http\Resources;

use App\Models\Refaccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Refacción del catálogo. Al cliente no se le dice cuántas hay, solo si hay.
 * Dentro de un servicio incluye la cantidad que lleva y si alcanza la existencia.
 *
 * @mixin Refaccion
 */
class RefaccionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cantidad = $this->pivot?->cantidad;

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'numero_parte' => $this->numero_parte,
            'marca' => $this->marca,
            'categoria' => $this->categoria,
            'descripcion' => $this->descripcion,
            'foto_url' => $this->fotoUrl(),
            'precio' => (float) $this->precio,
            'disponible' => $this->existencia > 0,
            $this->mergeWhen($cantidad !== null, fn (): array => [
                'cantidad' => (int) $cantidad,
                'subtotal' => (int) $cantidad * (float) $this->precio,
                'alcanza' => $this->alcanzaPara((int) $cantidad),
            ]),
        ];
    }
}
