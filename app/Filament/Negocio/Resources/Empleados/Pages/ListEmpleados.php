<?php

namespace App\Filament\Negocio\Resources\Empleados\Pages;

use App\Filament\Negocio\Resources\Empleados\EmpleadoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmpleados extends ListRecords
{
    protected static string $resource = EmpleadoResource::class;

    public function getSubheading(): ?string
    {
        return EmpleadoResource::avisoDeLimite();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
