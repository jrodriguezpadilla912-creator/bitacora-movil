<?php

namespace App\Http\Resources;

use App\Models\Refaccion;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Servicio
 */
class ServicioResource extends JsonResource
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
            'duracion_minutos' => $this->duracion_minutos,
            'precio' => (float) $this->precio,
            'mecanicos' => EmpleadoResource::collection($this->whenLoaded('empleados')),
            'refacciones' => RefaccionResource::collection($this->whenLoaded('refacciones')),
            'total_refacciones' => $this->whenLoaded('refacciones', fn (): float => $this->refacciones
                ->sum(fn (Refaccion $refaccion): float => $refaccion->pivot->cantidad * (float) $refaccion->precio)),
        ];
    }
}
