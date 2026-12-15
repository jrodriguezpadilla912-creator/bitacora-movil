<?php

namespace App\Filament\Negocio\Resources\Refacciones\Pages;

use App\Filament\Negocio\Resources\Refacciones\RefaccionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRefacciones extends ListRecords
{
    protected static string $resource = RefaccionResource::class;

    public function getSubheading(): ?string
    {
        return 'Las piezas que vendes. Asígnalas a tus servicios para que cada cita aparte lo que necesita.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
