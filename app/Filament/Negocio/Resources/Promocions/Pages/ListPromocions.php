<?php

namespace App\Filament\Negocio\Resources\Promocions\Pages;

use App\Filament\Negocio\Resources\Promocions\PromocionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPromocions extends ListRecords
{
    protected static string $resource = PromocionResource::class;

    public function getSubheading(): ?string
    {
        return PromocionResource::canCreate()
            ? null
            : 'Tu plan actual no incluye promociones. Cámbiate al plan Empresarial en "Planes" para enviarlas.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Enviar promoción'),
        ];
    }
}
