<?php

namespace App\Filament\Negocio\Resources\PlanMembresias\Pages;

use App\Filament\Negocio\Resources\PlanMembresias\PlanMembresiaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanMembresia extends EditRecord
{
    protected static string $resource = PlanMembresiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
