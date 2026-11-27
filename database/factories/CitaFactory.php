<?php

namespace Database\Factories;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Para datos rápidos. Para validar horarios usa AgendaService::agendar().
 *
 * @extends Factory<Cita>
 */
class CitaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now()->addDay()->setTime(10, 0);

        return [
            'cliente_id' => Cliente::factory(),
            'negocio_id' => fn (array $a) => Cliente::find($a['cliente_id'])->negocio_id,
            'servicio_id' => fn (array $a) => Servicio::factory()->create(['negocio_id' => $a['negocio_id']])->id,
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHour(),
            'estado' => EstadoCita::Confirmada,
            'origen' => 'panel',
            'precio' => 650,
        ];
    }
}
