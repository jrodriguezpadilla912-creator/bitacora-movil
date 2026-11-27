<?php

namespace Database\Factories;

use App\Models\Empleado;
use App\Models\Negocio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empleado>
 */
class EmpleadoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'nombre' => fake()->name(),
            'puesto' => 'Mecánico',
            'telefono' => fake()->numerify('##########'),
            'activo' => true,
        ];
    }
}
