<?php

namespace App\Filament\Negocio\Resources\Refacciones\Pages;

use App\Filament\Negocio\Resources\Refacciones\RefaccionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRefaccion extends EditRecord
{
    protected static string $resource = RefaccionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
