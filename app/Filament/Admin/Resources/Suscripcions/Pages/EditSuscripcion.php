<?php

namespace App\Filament\Admin\Resources\Suscripcions\Pages;

use App\Filament\Admin\Resources\Suscripcions\SuscripcionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSuscripcion extends EditRecord
{
    protected static string $resource = SuscripcionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
