<?php

namespace App\Filament\Negocio\Resources\Servicios\Pages;

use App\Filament\Negocio\Resources\Servicios\ServicioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServicios extends ListRecords
{
    protected static string $resource = ServicioResource::class;

    public function getSubheading(): ?string
    {
        return ServicioResource::avisoDeLimite();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
