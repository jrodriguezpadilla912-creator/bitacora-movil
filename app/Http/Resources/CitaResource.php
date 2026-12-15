<?php

namespace App\Http\Resources;

use App\Models\Cita;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cita
 */
class CitaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inicio' => $this->inicio->toIso8601String(),
            'fin' => $this->fin->toIso8601String(),
            'estado' => $this->estado->value,
            'estado_texto' => $this->estado->getLabel(),
            'servicio' => new ServicioResource($this->whenLoaded('servicio')),
            'mecanico' => new EmpleadoResource($this->whenLoaded('empleado')),
            'precio' => (float) $this->precio,
            'refacciones' => CitaRefaccionResource::collection($this->whenLoaded('refacciones')),
            'total_refacciones' => $this->whenLoaded('refacciones', fn (): float => $this->totalRefacciones()),
            'total_estimado' => $this->whenLoaded('refacciones', fn (): float => $this->totalEstimado()),
            'notas_cliente' => $this->notas_cliente,
            'notas_taller' => $this->notas_taller,
            'puntos_otorgados' => $this->puntos_otorgados,
            'se_puede_cancelar' => $this->estado->esCancelable() && $this->inicio->isFuture(),
            'motivo_cancelacion' => $this->motivo_cancelacion,
        ];
    }
}
