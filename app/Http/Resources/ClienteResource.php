<?php

namespace App\Http\Resources;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cliente
 */
class ClienteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'empresa' => $this->empresa,
            'unidad' => $this->unidad,
            'puntos' => $this->saldoPuntos(),
            'visitas' => $this->visitas()->count(),
            'avisos_no_leidos' => $this->avisos()->whereNull('leido_en')->count(),
            'membresia' => $this->membresiaActiva ? new MembresiaResource($this->membresiaActiva) : null,
        ];
    }
}
