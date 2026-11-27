<?php

namespace App\Filament\Negocio\Resources\PlanMembresias;

use App\Filament\Negocio\Resources\PlanMembresias\Pages\CreatePlanMembresia;
use App\Filament\Negocio\Resources\PlanMembresias\Pages\EditPlanMembresia;
use App\Filament\Negocio\Resources\PlanMembresias\Pages\ListPlanMembresias;
use App\Filament\Negocio\Resources\PlanMembresias\Schemas\PlanMembresiaForm;
use App\Filament\Negocio\Resources\PlanMembresias\Tables\PlanMembresiasTable;
use App\Models\PlanMembresia;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlanMembresiaResource extends Resource
{
    protected static ?string $model = PlanMembresia::class;

    /** Relación del negocio que Filament usa para filtrar por tenant. */
    protected static ?string $tenantRelationshipName = 'planesMembresia';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $modelLabel = 'plan de membresía';

    protected static ?string $pluralModelLabel = 'planes de membresía';

    protected static ?string $navigationLabel = 'Planes de membresía';

    protected static ?string $slug = 'planes-membresia';

    protected static string|\UnitEnum|null $navigationGroup = 'Clientes';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return PlanMembresiaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanMembresiasTable::configure($table);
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
            'index' => ListPlanMembresias::route('/'),
            'create' => CreatePlanMembresia::route('/create'),
            'edit' => EditPlanMembresia::route('/{record}/edit'),
        ];
    }
}
