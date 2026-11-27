<?php

namespace App\Services;

use App\Enums\EstadoPago;
use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Models\Negocio;
use App\Models\Pago;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Notifications\SuscripcionActivada;
use App\Notifications\SuscripcionTerminada;
use App\Notifications\VenceProximamente;
use App\Support\Correo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SuscripcionService
{
    /**
     * Crea una suscripción pendiente de pago con el precio vigente del plan.
     */
    public function contratar(Negocio $negocio, Plan $plan, Periodo $periodo, bool $renovacionAutomatica = false): Suscripcion
    {
        $precio = $plan->precioPara($periodo)
            ?? throw new InvalidArgumentException("El plan {$plan->nombre} no tiene precio para {$periodo->nombre}.");

        return $negocio->suscripciones()->create([
            'plan_id' => $plan->id,
            'periodo_id' => $periodo->id,
            'precio' => $precio->precio,
            'moneda' => $precio->moneda,
            'estado' => EstadoSuscripcion::Pendiente,
            'renovacion_automatica' => $renovacionAutomatica,
        ]);
    }

    /**
     * Registra un pago aprobado y activa la suscripción.
     * Si el negocio ya tiene tiempo vigente, el nuevo periodo empieza al terminar el actual.
     */
    public function registrarPago(
        Suscripcion $suscripcion,
        MetodoPago $metodo,
        ?string $referencia = null,
        ?float $monto = null,
    ): Pago {
        return DB::transaction(function () use ($suscripcion, $metodo, $referencia, $monto) {
            $pago = $suscripcion->pagos()->create([
                'monto' => $monto ?? $suscripcion->precio,
                'moneda' => $suscripcion->moneda,
                'metodo' => $metodo,
                'estado' => EstadoPago::Pagado,
                'referencia' => $referencia,
                'pagado_en' => now(),
            ]);

            if ($suscripcion->estado === EstadoSuscripcion::Pendiente) {
                $this->activar($suscripcion);
                DB::afterCommit(fn () => Correo::enviar($suscripcion->negocio, new SuscripcionActivada($suscripcion->load(['plan', 'periodo']))));
            }

            return $pago;
        });
    }

    public function activar(Suscripcion $suscripcion): Suscripcion
    {
        $ultimoFin = Suscripcion::query()
            ->where('negocio_id', $suscripcion->negocio_id)
            ->whereKeyNot($suscripcion->id)
            ->where('estado', EstadoSuscripcion::Activa)
            ->max('fecha_fin');

        $inicio = $ultimoFin && Carbon::parse($ultimoFin)->gte(today())
            ? Carbon::parse($ultimoFin)->addDay()
            : today();

        $suscripcion->update([
            'estado' => EstadoSuscripcion::Activa,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addMonthsNoOverflow($suscripcion->periodo->meses)->subDay(),
        ]);

        return $suscripcion;
    }

    public function cancelar(Suscripcion $suscripcion): Suscripcion
    {
        // Si se cobra por Stripe, se cancela allá también; el webhook confirmará y avisará al negocio.
        if ($suscripcion->stripe_subscription_id
            && ($stripeSub = $suscripcion->negocio->subscriptions()->where('stripe_id', $suscripcion->stripe_subscription_id)->first())
            && ! $stripeSub->canceled()) {
            $stripeSub->cancelNow();
        }

        $estabaCancelada = $suscripcion->estado === EstadoSuscripcion::Cancelada;

        $suscripcion->update([
            'estado' => EstadoSuscripcion::Cancelada,
            'cancelada_en' => now(),
            'renovacion_automatica' => false,
        ]);

        if (! $estabaCancelada) {
            Correo::enviar($suscripcion->negocio, new SuscripcionTerminada($suscripcion, cancelada: true));
        }

        return $suscripcion;
    }

    /**
     * Avisa a los negocios SIN renovación automática que su suscripción está por vencer.
     */
    public function avisarVencimientos(): int
    {
        $enviados = 0;

        foreach (config('gestor.avisos_vencimiento') as $dias) {
            Suscripcion::query()
                ->with(['negocio', 'plan'])
                ->where('estado', EstadoSuscripcion::Activa)
                ->where('renovacion_automatica', false)
                ->whereDate('fecha_fin', today()->addDays($dias))
                ->each(function (Suscripcion $s) use ($dias, &$enviados) {
                    Correo::enviar($s->negocio, new VenceProximamente($s, $dias));
                    $enviados++;
                });
        }

        return $enviados;
    }

    /**
     * Marca como vencidas las suscripciones activas cuya fecha de fin + días de gracia ya pasó.
     *
     * @return Collection<int, Suscripcion> las que se vencieron
     */
    public function marcarVencidas(): Collection
    {
        $vencidas = Suscripcion::query()
            ->with('negocio')
            ->where('estado', EstadoSuscripcion::Activa)
            ->whereDate('fecha_fin', '<', today()->subDays(config('gestor.dias_gracia')))
            ->get();

        foreach ($vencidas as $suscripcion) {
            $suscripcion->update(['estado' => EstadoSuscripcion::Vencida]);
            if ($suscripcion->negocio) {
                Correo::enviar($suscripcion->negocio, new SuscripcionTerminada($suscripcion));
            }
        }

        return $vencidas;
    }
}
