<?php

namespace App\Http\Resources;

use App\Models\Horario;
use App\Models\Negocio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Branding y datos públicos del negocio: con esto la app se "pinta" con su marca.
 *
 * @mixin Negocio
 */
class NegocioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'codigo' => $this->slug,
            'nombre' => $this->nombre_negocio,
            'descripcion' => $this->descripcion,
            'logo_url' => $this->logoUrl(),
            'colores' => [
                'primario' => $this->color_primario,
                'secundario' => $this->color_secundario,
            ],
            'contacto' => [
                'telefono' => $this->telefono,
                'email' => $this->email,
                'direccion' => collect([$this->direccion, $this->ciudad, $this->estado])->filter()->join(', ') ?: null,
            ],
            'horarios' => $this->horarios->map(fn (Horario $h): array => [
                'dia' => $h->nombreDia(),
                'dia_semana' => $h->dia_semana,
                'abierto' => $h->abierto,
                'abre' => $h->abierto ? substr($h->abre, 0, 5) : null,
                'cierra' => $h->abierto ? substr($h->cierra, 0, 5) : null,
            ]),
            'puntos_por_visita' => $this->puntos_por_visita,
            'disponible' => $this->disponibleEnApp(),
        ];
    }
}
