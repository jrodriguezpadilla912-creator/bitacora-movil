<?php

namespace Database\Factories;

use App\Models\Negocio;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servicio>
 */
class ServicioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'nombre' => fake()->randomElement([
                'Cambio de balatas', 'Diagnóstico electrónico', 'Cambio de clutch',
                'Alineación y balanceo', 'Afinación de motor diésel', 'Revisión de suspensión',
            ]),
            'descripcion' => fake()->sentence(),
            'duracion_minutos' => fake()->randomElement([30, 60, 90, 120]),
            'precio' => fake()->randomElement([350, 600, 950, 1500]),
            'activo' => true,
        ];
    }
}
