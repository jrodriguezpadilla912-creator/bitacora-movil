<?php

namespace Database\Factories;

use App\Models\Horario;
use App\Models\Negocio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Normalmente no hace falta: cada negocio nuevo recibe su horario predeterminado.
 *
 * @extends Factory<Horario>
 */
class HorarioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'negocio_id' => Negocio::factory(),
            'dia_semana' => fake()->numberBetween(0, 6),
            'abierto' => true,
            'abre' => '09:00',
            'cierra' => '18:00',
        ];
    }
}
