<?php

namespace App\Filament\Negocio\Resources\Empleados\Pages;

use App\Filament\Negocio\Resources\Empleados\EmpleadoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmpleado extends CreateRecord
{
    protected static string $resource = EmpleadoResource::class;
}
