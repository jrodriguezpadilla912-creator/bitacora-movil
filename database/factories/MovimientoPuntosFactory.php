<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\MovimientoPuntos;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MovimientoPuntos>
 */
class MovimientoPuntosFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'negocio_id' => fn (array $a) => Cliente::find($a['cliente_id'])->negocio_id,
            'puntos' => 10,
            'concepto' => 'Visita al taller',
        ];
    }
}
