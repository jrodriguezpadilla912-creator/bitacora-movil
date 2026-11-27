<?php

namespace App\Services;

use App\Enums\EstadoMembresia;
use App\Enums\MetodoPago;
use App\Models\Cliente;
use App\Models\Membresia;
use App\Models\PlanMembresia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Membresías que la refaccionaria vende a sus clientes: alta, renovación, cancelación y vencimiento.
 */
class MembresiaService
{
    public function __construct(private NotificadorCliente $notificador) {}

    /**
     * Asigna (o renueva) una membresía. Si el cliente ya tiene una vigente, la nueva queda
     * "programada" y empieza el día siguiente a que termine la actual: no pierde días.
     */
    public function asignar(
        Cliente $cliente,
        PlanMembresia $plan,
        ?MetodoPago $metodo = null,
        ?float $precio = null,
        ?string $referencia = null,
    ): Membresia {
        if ($plan->negocio_id !== $cliente->negocio_id) {
            throw new InvalidArgumentException('El plan no pertenece al negocio del cliente.');
        }

        return DB::transaction(function () use ($cliente, $plan, $metodo, $precio, $referencia) {
            $ultima = $cliente->membresias()
                ->whereIn('estado', [EstadoMembresia::Activa, EstadoMembresia::Programada])
                ->whereDate('fecha_fin', '>=', today())
                ->latest('fecha_fin')
                ->lockForUpdate()
                ->first();

            $inicio = $ultima ? $ultima->fecha_fin->copy()->addDay() : today();

            $membresia = $cliente->membresias()->create([
                'negocio_id' => $cliente->negocio_id,
                'plan_membresia_id' => $plan->id,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $this->calcularFin($inicio, $plan->duracion_meses),
                'estado' => $inicio->lte(today()) ? EstadoMembresia::Activa : EstadoMembresia::Programada,
                'precio' => $precio ?? $plan->precio,
                'metodo_pago' => $metodo,
                'referencia' => $referencia,
                'renovacion_de_id' => $ultima?->id,
            ]);

            DB::afterCommit(fn () => $this->notificador->avisar(
                $cliente,
                'membresia',
                $ultima ? 'Renovaste tu membresía' : "¡Bienvenido al plan {$plan->nombre}!",
                $ultima
                    ? "Tu plan {$plan->nombre} se extiende hasta el {$membresia->fecha_fin->format('d/m/Y')}."
                    : "Ya tienes tus beneficios hasta el {$membresia->fecha_fin->format('d/m/Y')}.",
            ));

            return $membresia;
        });
    }

    /**
     * Avisa a los clientes cuya membresía vence en N días y que no la han renovado.
     *
     * @return int avisos enviados
     */
    public function avisarVencimientos(int $dias = 3): int
    {
        $porVencer = Membresia::query()
            ->with(['cliente', 'plan'])
            ->where('estado', EstadoMembresia::Activa)
            ->whereDate('fecha_fin', today()->addDays($dias))
            ->whereDoesntHave('cliente.membresias', fn ($q) => $q->where('estado', EstadoMembresia::Programada))
            ->get();

        foreach ($porVencer as $m) {
            $this->notificador->avisar($m->cliente, 'membresia_por_vencer', 'Tu membresía está por vencer',
                "Tu plan {$m->plan->nombre} vence el {$m->fecha_fin->format('d/m/Y')}. Renuévalo en el mostrador para no perder tus beneficios.");
        }

        return $porVencer->count();
    }

    public function cancelar(Membresia $membresia): Membresia
    {
        $membresia->update(['estado' => EstadoMembresia::Cancelada]);

        return $membresia;
    }

    /**
     * Tarea diaria: vence las membresías que ya terminaron y activa las renovaciones programadas.
     *
     * @return array{vencidas: int, activadas: int}
     */
    public function actualizarEstados(): array
    {
        $vencidas = Membresia::query()
            ->where('estado', EstadoMembresia::Activa)
            ->whereDate('fecha_fin', '<', today())
            ->update(['estado' => EstadoMembresia::Vencida]);

        $activadas = Membresia::query()
            ->where('estado', EstadoMembresia::Programada)
            ->whereDate('fecha_inicio', '<=', today())
            ->update(['estado' => EstadoMembresia::Activa]);

        return ['vencidas' => $vencidas, 'activadas' => $activadas];
    }

    private function calcularFin(Carbon $inicio, int $meses): Carbon
    {
        return $inicio->copy()->addMonthsNoOverflow($meses)->subDay();
    }
}
