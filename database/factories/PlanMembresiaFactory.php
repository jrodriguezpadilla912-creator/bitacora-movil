<?php

namespace Database\Factories;

use App\Models\Negocio;
use App\Models\PlanMembresia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanMembresia>
 */
class PlanMembresiaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'nombre' => fake()->randomElement(['Transportista', 'Flotilla', 'Premium']),
            'precio' => 299,
            'duracion_meses' => 1,
            'descuento_refacciones' => 10,
            'descuento_servicios' => 5,
            'multiplicador_puntos' => '1.0',
            'beneficios' => ['Atención prioritaria'],
            'activo' => true,
        ];
    }
}
