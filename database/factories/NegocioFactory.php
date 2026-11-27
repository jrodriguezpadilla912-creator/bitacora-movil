<?php

namespace Database\Factories;

use App\Enums\EstadoSuscripcion;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Negocio>
 */
class NegocioFactory extends Factory
{
    protected $model = Negocio::class;

    public function definition(): array
    {
        return [
            'nombre_negocio' => 'Refaccionaria '.fake()->lastName(),
            'contacto_nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('##########'),
            'ciudad' => fake()->city(),
            'activo' => true,
        ];
    }

    /**
     * Negocio con suscripción activa a un plan de la plataforma (el plan debe existir: CatalogoSeeder).
     */
    public function conPlan(string $slugPlan = 'basico', int $meses = 1): static
    {
        return $this->afterCreating(function (Negocio $negocio) use ($slugPlan, $meses) {
            $plan = Plan::where('slug', $slugPlan)->firstOrFail();
            $periodo = Periodo::where('meses', $meses)->firstOrFail();

            $negocio->suscripciones()->create([
                'plan_id' => $plan->id,
                'periodo_id' => $periodo->id,
                'precio' => $plan->precioPara($periodo)?->precio ?? 0,
                'estado' => EstadoSuscripcion::Activa,
                'fecha_inicio' => today(),
                'fecha_fin' => today()->addMonthsNoOverflow($meses)->subDay(),
            ]);
        });
    }
}
