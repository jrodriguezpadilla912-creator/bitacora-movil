<?php

namespace Database\Factories;

use App\Enums\EstadoMembresia;
use App\Models\Cliente;
use App\Models\Membresia;
use App\Models\PlanMembresia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Prefiere MembresiaService::asignar() en pruebas de lógica; esto es para datos rápidos.
 *
 * @extends Factory<Membresia>
 */
class MembresiaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'negocio_id' => fn (array $a) => Cliente::find($a['cliente_id'])->negocio_id,
            'plan_membresia_id' => fn (array $a) => PlanMembresia::factory()->create(['negocio_id' => $a['negocio_id']])->id,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addMonth()->subDay(),
            'estado' => EstadoMembresia::Activa,
            'precio' => 299,
        ];
    }
}
