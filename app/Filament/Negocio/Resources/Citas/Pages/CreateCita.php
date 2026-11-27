<?php

namespace App\Filament\Negocio\Resources\Citas\Pages;

use App\Filament\Negocio\Resources\Citas\CitaResource;
use App\Services\AgendaService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CreateCita extends CreateRecord
{
    protected static string $resource = CitaResource::class;

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();

        // Permite llegar desde la ficha del cliente con ?cliente=ID ya elegido.
        if ($clienteId = request()->integer('cliente')) {
            $this->form->fill(['cliente_id' => $clienteId, 'fecha' => today()->toDateString()]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $negocio = Filament::getTenant();

        try {
            return app(AgendaService::class)->agendar(
                cliente: $negocio->clientes()->findOrFail($data['cliente_id']),
                servicio: $negocio->servicios()->findOrFail($data['servicio_id']),
                inicio: Carbon::parse("{$data['fecha']} {$data['hora']}"),
                empleado: filled($data['empleado_id'] ?? null) ? $negocio->empleados()->findOrFail($data['empleado_id']) : null,
                origen: 'panel',
                notasCliente: $data['notas_cliente'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['data.hora' => $e->getMessage()]);
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Cita agendada y confirmada';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
