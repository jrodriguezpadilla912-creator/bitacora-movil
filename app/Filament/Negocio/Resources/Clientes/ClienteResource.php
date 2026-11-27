<?php

namespace App\Filament\Negocio\Resources\Clientes;

use App\Filament\Negocio\Concerns\LimitadoPorPlan;
use App\Filament\Negocio\Resources\Clientes\Pages\CreateCliente;
use App\Filament\Negocio\Resources\Clientes\Pages\EditCliente;
use App\Filament\Negocio\Resources\Clientes\Pages\ListClientes;
use App\Filament\Negocio\Resources\Clientes\Pages\ViewCliente;
use App\Filament\Negocio\Resources\Clientes\RelationManagers\CitasRelationManager;
use App\Filament\Negocio\Resources\Clientes\RelationManagers\MembresiasRelationManager;
use App\Filament\Negocio\Resources\Clientes\RelationManagers\MovimientosPuntosRelationManager;
use App\Filament\Negocio\Resources\Clientes\Schemas\ClienteForm;
use App\Filament\Negocio\Resources\Clientes\Schemas\ClienteInfolist;
use App\Filament\Negocio\Resources\Clientes\Tables\ClientesTable;
use App\Models\Cliente;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClienteResource extends Resource
{
    use LimitadoPorPlan;

    protected static string $recursoDelPlan = 'clientes';

    protected static ?string $model = Cliente::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'clientes';

    protected static string|UnitEnum|null $navigationGroup = 'Clientes';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nombre';

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['nombre', 'email', 'telefono', 'empresa', 'unidad'];
    }

    public static function form(Schema $schema): Schema
    {
        return ClienteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ClienteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CitasRelationManager::class,
            MembresiasRelationManager::class,
            MovimientosPuntosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientes::route('/'),
            'create' => CreateCliente::route('/create'),
            'view' => ViewCliente::route('/{record}'),
            'edit' => EditCliente::route('/{record}/edit'),
        ];
    }
}
