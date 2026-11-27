<?php

namespace App\Http\Resources;

use App\Models\Aviso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Aviso
 */
class AvisoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'datos' => $this->datos ?? (object) [],
            'leido' => $this->leido_en !== null,
            'fecha' => $this->created_at->toIso8601String(),
        ];
    }
}
