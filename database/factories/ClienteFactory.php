<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Negocio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('##########'),
            'empresa' => fake()->optional()->company(),
            'unidad' => fake()->randomElement(['Kenworth T680', 'Freightliner Cascadia', 'International LT', 'Volvo VNL']).' '.fake()->numberBetween(2012, 2024),
            'activo' => true,
        ];
    }
}
