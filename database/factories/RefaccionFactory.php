<?php

namespace Database\Factories;

use App\Models\Negocio;
use App\Models\Refaccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refaccion>
 */
class RefaccionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'nombre' => fake()->randomElement([
                'Balata delantera', 'Filtro de aceite', 'Filtro de diésel', 'Líquido de frenos',
                'Aceite 15W-40 (galón)', 'Disco de clutch', 'Amortiguador', 'Banda del alternador',
            ]),
            'numero_parte' => strtoupper(fake()->bothify('??-####')),
            'marca' => fake()->randomElement(['Fras-le', 'Fleetguard', 'Bendix', 'Monroe', 'Eaton']),
            'categoria' => fake()->randomElement(['Frenos', 'Filtros', 'Lubricantes', 'Suspensión', 'Motor']),
            'precio' => fake()->randomElement([150, 280, 450, 900, 1800]),
            'existencia' => 20,
            'activo' => true,
        ];
    }

    public function agotada(): static
    {
        return $this->state(['existencia' => 0]);
    }
}
