<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmpleadoResource;
use App\Http\Resources\ServicioResource;
use App\Services\DisponibilidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CatalogoController extends Controller
{
    /** Servicios del taller que el cliente puede agendar, con los mecánicos que los hacen y las refacciones que llevan. */
    public function servicios(Request $request): AnonymousResourceCollection
    {
        $servicios = $request->user()->negocio->servicios()
            ->where('activo', true)
            ->whereHas('empleados', fn ($q) => $q->where('empleados.activo', true))
            ->with([
                'empleados' => fn ($q) => $q->where('empleados.activo', true)->orderBy('nombre'),
                'refacciones' => fn ($q) => $q->where('refacciones.activo', true)->orderBy('nombre'),
            ])
            ->orderBy('orden')
            ->get();

        return ServicioResource::collection($servicios);
    }

    /**
     * Horarios libres de un servicio en un día (opcionalmente con un mecánico en particular).
     * GET /disponibilidad?servicio_id=1&fecha=2026-12-01&mecanico_id=3
     */
    public function disponibilidad(Request $request, DisponibilidadService $disponibilidad): JsonResponse
    {
        $negocio = $request->user()->negocio;

        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', Rule::exists('servicios', 'id')->where('negocio_id', $negocio->id)->where('activo', true)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(60)->toDateString()],
            'mecanico_id' => ['nullable', 'integer', Rule::exists('empleados', 'id')->where('negocio_id', $negocio->id)->where('activo', true)],
        ]);

        $servicio = $negocio->servicios()->findOrFail($datos['servicio_id']);
        $mecanico = isset($datos['mecanico_id']) ? $negocio->empleados()->findOrFail($datos['mecanico_id']) : null;

        $horarios = $disponibilidad->horarios($servicio, Carbon::parse($datos['fecha']), $mecanico);

        return response()->json([
            'fecha' => $datos['fecha'],
            'servicio' => new ServicioResource($servicio),
            'horarios' => $horarios->map(fn (array $slot): array => [
                'inicio' => $slot['inicio']->format('Y-m-d H:i'),
                'hora' => $slot['inicio']->format('H:i'),
                'fin' => $slot['fin']->format('H:i'),
                'mecanicos' => EmpleadoResource::collection($slot['empleados']),
            ])->values(),
        ]);
    }
}
