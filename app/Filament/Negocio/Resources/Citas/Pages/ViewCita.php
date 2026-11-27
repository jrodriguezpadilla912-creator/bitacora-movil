<?php

namespace App\Filament\Negocio\Resources\Citas\Pages;

use App\Filament\Negocio\Resources\Citas\AccionesCita;
use App\Filament\Negocio\Resources\Citas\CitaResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCita extends ViewRecord
{
    protected static string $resource = CitaResource::class;

    protected function getHeaderActions(): array
    {
        return AccionesCita::todas();
    }
}
