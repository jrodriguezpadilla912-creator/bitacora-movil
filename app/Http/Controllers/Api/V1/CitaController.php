<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoCita;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AgendarCitaRequest;
use App\Http\Resources\CitaResource;
use App\Models\Cita;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class CitaController extends Controller
{
    /**
     * Citas del cliente. ?tipo=proximas (por defecto) | historial | visitas
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tipo = $request->query('tipo', 'proximas');

        $citas = $request->user()->citas()
            ->with(['servicio', 'empleado', 'refacciones'])
            ->when($tipo === 'proximas', fn ($q) => $q
                ->where('fin', '>=', now())
                ->whereIn('estado', [EstadoCita::Pendiente, EstadoCita::Confirmada, EstadoCita::EnServicio])
                ->orderBy('inicio'))
            ->when($tipo === 'historial', fn ($q) => $q
                ->where(fn ($q) => $q->where('fin', '<', now())->orWhereIn('estado', [EstadoCita::Terminada, EstadoCita::Cancelada, EstadoCita::NoAsistio]))
                ->orderByDesc('inicio'))
            ->when($tipo === 'visitas', fn ($q) => $q->where('estado', EstadoCita::Terminada)->orderByDesc('inicio'))
            ->paginate(20);

        return CitaResource::collection($citas);
    }

    public function store(AgendarCitaRequest $request, AgendaService $agenda): JsonResponse
    {
        $cliente = $request->user();

        try {
            $cita = $agenda->agendar(
                cliente: $cliente,
                servicio: $cliente->negocio->servicios()->findOrFail($request->integer('servicio_id')),
                inicio: Carbon::createFromFormat('Y-m-d H:i', $request->input('inicio')),
                empleado: $request->filled('mecanico_id') ? $cliente->negocio->empleados()->findOrFail($request->integer('mecanico_id')) : null,
                origen: 'app',
                notasCliente: $request->input('notas'),
                refaccionesQueTraeElCliente: array_map('intval', $request->input('trae_cliente', [])),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['inicio' => [$e->getMessage()]]], 422);
        }

        return (new CitaResource($cita->load(['servicio', 'empleado', 'refacciones'])))
            ->additional(['message' => 'Cita solicitada. Te avisaremos cuando el taller la confirme.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Cita $cita): CitaResource
    {
        $this->asegurarQueEsSuya($request, $cita);

        return new CitaResource($cita->load(['servicio', 'empleado', 'refacciones']));
    }

    public function cancelar(Request $request, Cita $cita, AgendaService $agenda): JsonResponse
    {
        $this->asegurarQueEsSuya($request, $cita);
        $motivo = $request->validate(['motivo' => ['nullable', 'string', 'max:255']])['motivo'] ?? null;

        if ($cita->inicio->isPast()) {
            return response()->json(['message' => 'Esta cita ya pasó y no se puede cancelar desde la app.'], 422);
        }

        try {
            $agenda->cancelar($cita, $motivo ?? 'Cancelada por el cliente desde la app', porCliente: true);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new CitaResource($cita->load(['servicio', 'empleado', 'refacciones'])))
            ->additional(['message' => 'Cita cancelada.'])
            ->response();
    }

    /** Un cliente solo puede ver y cancelar sus propias citas (404 para no revelar que existen). */
    private function asegurarQueEsSuya(Request $request, Cita $cita): void
    {
        abort_unless($cita->cliente_id === $request->user()->id, 404);
    }
}
