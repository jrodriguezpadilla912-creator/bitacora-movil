<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Servicio;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Agenda del taller: crear citas y moverlas por su flujo
 * (por confirmar → confirmada → en servicio → terminada, o cancelada / no asistió).
 */
class AgendaService
{
    public function __construct(
        private DisponibilidadService $disponibilidad,
        private PuntosService $puntos,
        private NotificadorCliente $notificador,
        private RefaccionesService $refacciones,
    ) {}

    /**
     * Agenda una cita si el horario sigue libre. Desde la app queda "por confirmar";
     * desde el panel del negocio queda confirmada de una vez.
     *
     * Copia las refacciones del servicio a la cita; si queda confirmada, las aparta de una vez.
     *
     * @param  'panel'|'app'  $origen
     * @param  list<int>  $refaccionesQueTraeElCliente
     */
    public function agendar(
        Cliente $cliente,
        Servicio $servicio,
        CarbonInterface $inicio,
        ?Empleado $empleado = null,
        string $origen = 'panel',
        ?string $notasCliente = null,
        array $refaccionesQueTraeElCliente = [],
    ): Cita {
        if ($servicio->negocio_id !== $cliente->negocio_id || ($empleado && $empleado->negocio_id !== $cliente->negocio_id)) {
            throw new InvalidArgumentException('El servicio o el mecánico no pertenecen al negocio del cliente.');
        }

        if (! $cliente->activo) {
            throw new InvalidArgumentException('El cliente está desactivado.');
        }

        $inicio = Carbon::parse($inicio)->seconds(0);

        return DB::transaction(function () use ($cliente, $servicio, $inicio, $empleado, $origen, $notasCliente, $refaccionesQueTraeElCliente) {
            // Bloquea a los mecánicos del servicio para que dos personas no agarren el mismo horario.
            $servicio->empleados()->withoutGlobalScopes()->lockForUpdate()->get();

            $asignado = $this->disponibilidad->mecanicoLibre($servicio, $inicio, $empleado);

            if (! $asignado) {
                throw new InvalidArgumentException('Ese horario ya no está disponible. Elige otro.');
            }

            $confirmada = $origen === 'panel';

            $cita = Cita::create([
                'negocio_id' => $cliente->negocio_id,
                'cliente_id' => $cliente->id,
                'servicio_id' => $servicio->id,
                'empleado_id' => $asignado->id,
                'inicio' => $inicio,
                'fin' => $inicio->copy()->addMinutes($servicio->duracion_minutos),
                'estado' => $confirmada ? EstadoCita::Confirmada : EstadoCita::Pendiente,
                'confirmada_en' => $confirmada ? now() : null,
                'origen' => $origen,
                'precio' => $servicio->precio,
                'notas_cliente' => $notasCliente,
            ]);

            $this->refacciones->copiarKit($cita, $servicio, $refaccionesQueTraeElCliente);

            // Si la agendó el taller, las piezas se apartan ya y el cliente se entera en su app.
            if ($confirmada) {
                $this->refacciones->apartar($cita);
                DB::afterCommit(fn () => $this->avisar($cita, 'cita_agendada', 'Te agendamos una cita',
                    "{$servicio->nombre} el {$this->cuando($cita)}."));
            }

            return $cita;
        });
    }

    public function confirmar(Cita $cita): Cita
    {
        $this->exigirEstado($cita, [EstadoCita::Pendiente]);
        $cita->update(['estado' => EstadoCita::Confirmada, 'confirmada_en' => now()]);
        $this->refacciones->apartar($cita);

        $this->avisar($cita, 'cita_confirmada', 'Tu cita fue confirmada',
            "Te esperamos el {$this->cuando($cita)} para {$cita->servicio->nombre}.");

        return $cita;
    }

    /** La unidad llegó al taller. */
    public function iniciar(Cita $cita): Cita
    {
        $this->exigirEstado($cita, [EstadoCita::Pendiente, EstadoCita::Confirmada]);
        $cita->update(['estado' => EstadoCita::EnServicio, 'iniciada_en' => now()]);
        $this->refacciones->apartar($cita);

        return $cita;
    }

    /** Servicio terminado: cuenta como visita y suma puntos (una sola vez). */
    public function terminar(Cita $cita, ?string $notasTaller = null, ?User $usuario = null): Cita
    {
        $this->exigirEstado($cita, [EstadoCita::Confirmada, EstadoCita::EnServicio]);

        return DB::transaction(function () use ($cita, $notasTaller, $usuario) {
            $puntos = $this->puntos->puntosPorVisita($cita->cliente);
            $this->refacciones->apartar($cita);

            $cita->update([
                'estado' => EstadoCita::Terminada,
                'terminada_en' => now(),
                'iniciada_en' => $cita->iniciada_en ?? now(),
                'notas_taller' => $notasTaller ?? $cita->notas_taller,
                'puntos_otorgados' => $puntos,
            ]);

            if ($puntos > 0) {
                $this->puntos->sumar($cita->cliente, $puntos, "Visita: {$cita->servicio->nombre}", $cita, $usuario);
            }

            DB::afterCommit(fn () => $this->avisar($cita, 'cita_terminada', '¡Tu unidad está lista!',
                $puntos > 0
                    ? "Terminamos: {$cita->servicio->nombre}. Ganaste {$puntos} puntos. ¡Gracias por tu visita!"
                    : "Terminamos: {$cita->servicio->nombre}. ¡Gracias por tu visita!"));

            return $cita;
        });
    }

    /**
     * @param  bool  $porCliente  true si la canceló el propio cliente desde la app (no se le avisa a él mismo)
     */
    public function cancelar(Cita $cita, ?string $motivo = null, bool $porCliente = false): Cita
    {
        if (! $cita->estado->esCancelable()) {
            throw new InvalidArgumentException('Esta cita ya no se puede cancelar.');
        }

        $cita->update([
            'estado' => EstadoCita::Cancelada,
            'cancelada_en' => now(),
            'motivo_cancelacion' => $motivo,
        ]);
        $this->refacciones->liberar($cita);

        if (! $porCliente) {
            $this->avisar($cita, 'cita_cancelada', 'Tu cita fue cancelada',
                "El taller canceló tu cita del {$this->cuando($cita)}".($motivo ? ": {$motivo}" : '.').' Puedes agendar otra desde la app.');
        }

        return $cita;
    }

    /**
     * Recordatorio de las citas confirmadas que empiezan dentro de las próximas horas (una vez por cita).
     *
     * @return int recordatorios enviados
     */
    public function enviarRecordatorios(): int
    {
        $citas = Cita::query()
            ->withoutGlobalScopes()
            ->with(['cliente', 'servicio'])
            ->where('estado', EstadoCita::Confirmada)
            ->whereNull('recordatorio_enviado_en')
            ->whereBetween('inicio', [now(), now()->addHours(config('gestor.horas_recordatorio'))])
            ->get();

        foreach ($citas as $cita) {
            $cita->update(['recordatorio_enviado_en' => now()]);
            $this->avisar($cita, 'recordatorio', 'Recordatorio de tu cita',
                ($cita->inicio->isToday() ? 'Hoy' : 'Mañana')." a las {$cita->inicio->format('H:i')}: {$cita->servicio->nombre}. ¡Te esperamos!");
        }

        return $citas->count();
    }

    private function avisar(Cita $cita, string $tipo, string $titulo, string $mensaje): void
    {
        $this->notificador->avisar($cita->cliente, $tipo, $titulo, $mensaje, ['cita_id' => $cita->id]);
    }

    /** "viernes 27/11 a las 11:00" */
    private function cuando(Cita $cita): string
    {
        return $cita->inicio->translatedFormat('l d/m').' a las '.$cita->inicio->format('H:i');
    }

    public function marcarNoAsistio(Cita $cita): Cita
    {
        $this->exigirEstado($cita, [EstadoCita::Pendiente, EstadoCita::Confirmada]);
        $cita->update(['estado' => EstadoCita::NoAsistio]);
        $this->refacciones->liberar($cita);

        return $cita;
    }

    /** Cambia el mecánico de una cita, si el nuevo está libre a esa hora. */
    public function reasignar(Cita $cita, Empleado $empleado): Cita
    {
        $this->exigirEstado($cita, [EstadoCita::Pendiente, EstadoCita::Confirmada]);

        if (! $this->disponibilidad->mecanicoLibre($cita->servicio, $cita->inicio, $empleado, $cita->id)) {
            throw new InvalidArgumentException("{$empleado->nombre} no está disponible a esa hora o no realiza este servicio.");
        }

        $cita->update(['empleado_id' => $empleado->id]);

        return $cita;
    }

    /**
     * @param  list<EstadoCita>  $permitidos
     */
    private function exigirEstado(Cita $cita, array $permitidos): void
    {
        if (! in_array($cita->estado, $permitidos, true)) {
            throw new InvalidArgumentException("La cita está \"{$cita->estado->getLabel()}\" y no se puede hacer eso.");
        }
    }
}
