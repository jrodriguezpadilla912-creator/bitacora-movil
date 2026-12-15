<?php

namespace App\Http\Resources;

use App\Models\CitaRefaccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CitaRefaccion
 */
class CitaRefaccionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'refaccion_id' => $this->refaccion_id,
            'nombre' => $this->nombre,
            'numero_parte' => $this->numero_parte,
            'cantidad' => $this->cantidad,
            'precio_unitario' => (float) $this->precio_unitario,
            'subtotal' => $this->subtotal(),
            'estado' => $this->estado->value,
            'estado_texto' => $this->estado->getLabel(),
        ];
    }
}
