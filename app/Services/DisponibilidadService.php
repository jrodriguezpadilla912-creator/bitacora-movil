<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Empleado;
use App\Models\Servicio;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Calcula los horarios en los que se puede agendar un servicio:
 * dentro del horario de atención, con la duración del servicio y con al menos un mecánico libre.
 */
class DisponibilidadService
{
    /** Cada cuántos minutos se ofrecen horarios (8:00, 8:30, 9:00...). */
    public const INTERVALO_MINUTOS = 30;

    /** No se puede agendar con menos de esta anticipación. */
    public const ANTICIPACION_MINUTOS = 60;

    /**
     * Horarios libres de un día.
     *
     * @return Collection<int, array{inicio: Carbon, fin: Carbon, empleados: Collection<int, Empleado>}>
     */
    public function horarios(Servicio $servicio, CarbonInterface $dia, ?Empleado $empleado = null, ?int $ignorarCitaId = null): Collection
    {
        $dia = Carbon::parse($dia)->startOfDay();
        $horario = $servicio->negocio->horarios()->where('dia_semana', $dia->dayOfWeek)->first();

        if (! $servicio->activo || ! $horario?->abierto || ! $horario->abre || ! $horario->cierra) {
            return collect();
        }

        $apertura = $dia->copy()->setTimeFromTimeString($horario->abre);
        $cierre = $dia->copy()->setTimeFromTimeString($horario->cierra);
        $candidatos = $this->mecanicosQueLoHacen($servicio, $empleado);

        if ($candidatos->isEmpty()) {
            return collect();
        }

        $citas = Cita::query()
            ->withoutGlobalScopes()
            ->whereIn('empleado_id', $candidatos->pluck('id'))
            ->traslapadas($apertura, $cierre)
            ->when($ignorarCitaId, fn ($q) => $q->whereKeyNot($ignorarCitaId))
            ->get(['id', 'empleado_id', 'inicio', 'fin'])
            ->groupBy('empleado_id');

        $minimo = now()->addMinutes(self::ANTICIPACION_MINUTOS);
        $libres = collect();

        for ($inicio = $apertura->copy(); $inicio->copy()->addMinutes($servicio->duracion_minutos)->lte($cierre); $inicio->addMinutes(self::INTERVALO_MINUTOS)) {
            if ($inicio->lt($minimo)) {
                continue;
            }

            $fin = $inicio->copy()->addMinutes($servicio->duracion_minutos);
            $disponibles = $candidatos->reject(fn (Empleado $e) => ($citas[$e->id] ?? collect())
                ->contains(fn (Cita $c) => $c->inicio->lt($fin) && $c->fin->gt($inicio)));

            if ($disponibles->isNotEmpty()) {
                $libres->push(['inicio' => $inicio->copy(), 'fin' => $fin, 'empleados' => $disponibles->values()]);
            }
        }

        return $libres;
    }

    /**
     * El mecánico al que conviene asignar la cita: el elegido si está libre o, si no se eligió,
     * el que tenga menos citas ese día. Null si nadie puede a esa hora.
     */
    public function mecanicoLibre(Servicio $servicio, CarbonInterface $inicio, ?Empleado $preferido = null, ?int $ignorarCitaId = null): ?Empleado
    {
        $inicio = Carbon::parse($inicio);
        $slot = $this->horarios($servicio, $inicio, $preferido, $ignorarCitaId)
            ->first(fn (array $s) => $s['inicio']->equalTo($inicio));

        if (! $slot) {
            return null;
        }

        return $slot['empleados']
            ->sortBy(fn (Empleado $e) => Cita::query()
                ->withoutGlobalScopes()
                ->where('empleado_id', $e->id)
                ->whereDate('inicio', $inicio->toDateString())
                ->count())
            ->first();
    }

    /**
     * @return Collection<int, Empleado>
     */
    private function mecanicosQueLoHacen(Servicio $servicio, ?Empleado $empleado): Collection
    {
        return $servicio->empleados()
            ->withoutGlobalScopes()
            ->where('empleados.activo', true)
            ->where('empleados.negocio_id', $servicio->negocio_id)
            ->when($empleado, fn ($q) => $q->whereKey($empleado->id))
            ->get();
    }
}
