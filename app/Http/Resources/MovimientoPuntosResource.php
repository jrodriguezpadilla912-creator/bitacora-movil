<?php

namespace App\Http\Resources;

use App\Models\MovimientoPuntos;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MovimientoPuntos
 */
class MovimientoPuntosResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->created_at->toIso8601String(),
            'puntos' => $this->puntos,
            'concepto' => $this->concepto,
        ];
    }
}
