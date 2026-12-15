<?php

namespace App\Filament\Negocio\Resources\Refacciones;

use App\Filament\Negocio\Resources\Refacciones\Pages\CreateRefaccion;
use App\Filament\Negocio\Resources\Refacciones\Pages\EditRefaccion;
use App\Filament\Negocio\Resources\Refacciones\Pages\ListRefacciones;
use App\Filament\Negocio\Resources\Refacciones\Schemas\RefaccionForm;
use App\Filament\Negocio\Resources\Refacciones\Tables\RefaccionesTable;
use App\Models\Refaccion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Catálogo de refacciones de la tienda: lo que vende y cuánto tiene en existencia.
 */
class RefaccionResource extends Resource
{
    protected static ?string $model = Refaccion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $modelLabel = 'refacción';

    protected static ?string $pluralModelLabel = 'refacciones';

    protected static string|UnitEnum|null $navigationGroup = 'Taller';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'refacciones';

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return RefaccionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RefaccionesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRefacciones::route('/'),
            'create' => CreateRefaccion::route('/create'),
            'edit' => EditRefaccion::route('/{record}/edit'),
        ];
    }
}
