<?php

namespace App\Filament\Negocio\Resources\PlanMembresias\Pages;

use App\Filament\Negocio\Resources\PlanMembresias\PlanMembresiaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanMembresias extends ListRecords
{
    protected static string $resource = PlanMembresiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
