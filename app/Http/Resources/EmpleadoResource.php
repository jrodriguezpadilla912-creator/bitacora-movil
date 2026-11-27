<?php

namespace App\Http\Resources;

use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Solo datos públicos del mecánico (sin teléfono ni correo).
 *
 * @mixin Empleado
 */
class EmpleadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'puesto' => $this->puesto,
            'foto_url' => $this->fotoUrl(),
        ];
    }
}
