<?php

namespace App\Http\Resources;

use App\Models\Membresia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Membresia
 */
class MembresiaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estado' => $this->estado->value,
            'estado_texto' => $this->estado->getLabel(),
            'fecha_inicio' => $this->fecha_inicio->toDateString(),
            'fecha_fin' => $this->fecha_fin->toDateString(),
            'dias_restantes' => $this->diasRestantes(),
            'plan' => new PlanMembresiaResource($this->plan),
        ];
    }
}
