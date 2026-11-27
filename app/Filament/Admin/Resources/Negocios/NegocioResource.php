<?php

namespace App\Filament\Admin\Resources\Negocios;

use App\Filament\Admin\Resources\Negocios\Pages\CreateNegocio;
use App\Filament\Admin\Resources\Negocios\Pages\EditNegocio;
use App\Filament\Admin\Resources\Negocios\Pages\ListNegocios;
use App\Filament\Admin\Resources\Negocios\Pages\ViewNegocio;
use App\Filament\Admin\Resources\Negocios\Schemas\NegocioForm;
use App\Filament\Admin\Resources\Negocios\Schemas\NegocioInfolist;
use App\Filament\Admin\Resources\Negocios\Tables\NegociosTable;
use App\Models\Negocio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class NegocioResource extends Resource
{
    protected static ?string $model = Negocio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $modelLabel = 'negocio';

    protected static ?string $pluralModelLabel = 'negocios';

    protected static ?string $slug = 'negocios';

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nombre_negocio';

    public static function form(Schema $schema): Schema
    {
        return NegocioForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return NegocioInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NegociosTable::configure($table);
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
            'index' => ListNegocios::route('/'),
            'create' => CreateNegocio::route('/create'),
            'view' => ViewNegocio::route('/{record}'),
            'edit' => EditNegocio::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
