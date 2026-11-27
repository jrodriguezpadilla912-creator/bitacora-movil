<?php

namespace App\Http\Resources;

use App\Models\PlanMembresia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanMembresia
 */
class PlanMembresiaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'precio' => (float) $this->precio,
            'duracion' => $this->duracionTexto(),
            'duracion_meses' => $this->duracion_meses,
            'descuento_refacciones' => $this->descuento_refacciones,
            'descuento_servicios' => $this->descuento_servicios,
            'multiplicador_puntos' => (float) $this->multiplicador_puntos,
            'beneficios' => $this->beneficios ?? [],
            'color' => $this->color,
        ];
    }
}
