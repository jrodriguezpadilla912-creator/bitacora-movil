<?php

namespace App\Filament\Negocio\Resources\Promocions\Pages;

use App\Filament\Negocio\Resources\Promocions\PromocionResource;
use App\Models\Promocion;
use App\Services\NotificadorCliente;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePromocion extends CreateRecord
{
    protected static string $resource = PromocionResource::class;

    protected static ?string $title = 'Enviar promoción';

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $negocio = Filament::getTenant();
        $clientes = Promocion::clientesDelSegmento($negocio, $data['segmento'])->get();

        $promocion = $negocio->promociones()->create([
            'titulo' => $data['titulo'],
            'mensaje' => $data['mensaje'],
            'segmento' => $data['segmento'],
            'destinatarios' => $clientes->count(),
            'user_id' => auth()->id(),
        ]);

        $promocion->update(['enviados_push' => app(NotificadorCliente::class)->enviarPromocion($promocion, $clientes)]);

        return $promocion;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return "Promoción enviada a {$this->getRecord()->destinatarios} clientes";
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Enviar ahora')
            ->requiresConfirmation()
            ->modalHeading('¿Enviar la promoción?')
            ->modalDescription('Se enviará de inmediato y no se puede deshacer.');
    }
}
