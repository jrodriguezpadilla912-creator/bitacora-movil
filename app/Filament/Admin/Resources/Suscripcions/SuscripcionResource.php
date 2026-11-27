<?php

namespace App\Filament\Admin\Resources\Suscripcions;

use App\Filament\Admin\Resources\Suscripcions\Pages\CreateSuscripcion;
use App\Filament\Admin\Resources\Suscripcions\Pages\EditSuscripcion;
use App\Filament\Admin\Resources\Suscripcions\Pages\ListSuscripcions;
use App\Filament\Admin\Resources\Suscripcions\Pages\ViewSuscripcion;
use App\Filament\Admin\Resources\Suscripcions\Schemas\SuscripcionForm;
use App\Filament\Admin\Resources\Suscripcions\Schemas\SuscripcionInfolist;
use App\Filament\Admin\Resources\Suscripcions\Tables\SuscripcionsTable;
use App\Models\Suscripcion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SuscripcionResource extends Resource
{
    protected static ?string $model = Suscripcion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $modelLabel = 'suscripción';

    protected static ?string $pluralModelLabel = 'suscripciones';

    protected static ?string $slug = 'suscripciones';

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return SuscripcionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SuscripcionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SuscripcionsTable::configure($table);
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
            'index' => ListSuscripcions::route('/'),
            'create' => CreateSuscripcion::route('/create'),
            'view' => ViewSuscripcion::route('/{record}'),
            'edit' => EditSuscripcion::route('/{record}/edit'),
        ];
    }
}
