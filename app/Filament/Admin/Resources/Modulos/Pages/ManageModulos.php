<?php

namespace App\Filament\Admin\Resources\Modulos\Pages;

use App\Filament\Admin\Resources\Modulos\ModuloResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageModulos extends ManageRecords
{
    protected static string $resource = ModuloResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
