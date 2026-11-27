<?php

namespace App\Filament\Negocio\Resources\Servicios;

use App\Filament\Negocio\Concerns\LimitadoPorPlan;
use App\Filament\Negocio\Resources\Servicios\Pages\CreateServicio;
use App\Filament\Negocio\Resources\Servicios\Pages\EditServicio;
use App\Filament\Negocio\Resources\Servicios\Pages\ListServicios;
use App\Filament\Negocio\Resources\Servicios\Schemas\ServicioForm;
use App\Filament\Negocio\Resources\Servicios\Tables\ServiciosTable;
use App\Models\Servicio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ServicioResource extends Resource
{
    use LimitadoPorPlan;

    protected static string $recursoDelPlan = 'servicios';

    protected static ?string $model = Servicio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $modelLabel = 'servicio';

    protected static ?string $pluralModelLabel = 'servicios';

    protected static string|UnitEnum|null $navigationGroup = 'Taller';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return ServicioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiciosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServicios::route('/'),
            'create' => CreateServicio::route('/create'),
            'edit' => EditServicio::route('/{record}/edit'),
        ];
    }
}
