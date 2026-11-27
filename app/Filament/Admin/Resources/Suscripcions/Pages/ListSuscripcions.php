<?php

namespace App\Filament\Admin\Resources\Suscripcions\Pages;

use App\Filament\Admin\Resources\Suscripcions\SuscripcionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSuscripcions extends ListRecords
{
    protected static string $resource = SuscripcionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
