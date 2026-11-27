<?php

namespace App\Filament\Negocio\Resources\Empleados;

use App\Filament\Negocio\Concerns\LimitadoPorPlan;
use App\Filament\Negocio\Resources\Empleados\Pages\CreateEmpleado;
use App\Filament\Negocio\Resources\Empleados\Pages\EditEmpleado;
use App\Filament\Negocio\Resources\Empleados\Pages\ListEmpleados;
use App\Filament\Negocio\Resources\Empleados\Schemas\EmpleadoForm;
use App\Filament\Negocio\Resources\Empleados\Tables\EmpleadosTable;
use App\Models\Empleado;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmpleadoResource extends Resource
{
    use LimitadoPorPlan;

    protected static string $recursoDelPlan = 'empleados';

    protected static ?string $model = Empleado::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $modelLabel = 'mecánico';

    protected static ?string $pluralModelLabel = 'mecánicos y personal';

    protected static ?string $navigationLabel = 'Mecánicos';

    protected static ?string $slug = 'mecanicos';

    protected static string|UnitEnum|null $navigationGroup = 'Taller';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return EmpleadoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmpleadosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmpleados::route('/'),
            'create' => CreateEmpleado::route('/create'),
            'edit' => EditEmpleado::route('/{record}/edit'),
        ];
    }
}
