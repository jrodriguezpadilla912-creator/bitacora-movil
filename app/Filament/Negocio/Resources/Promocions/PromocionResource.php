<?php

namespace App\Filament\Negocio\Resources\Promocions;

use App\Filament\Negocio\Resources\Promocions\Pages\CreatePromocion;
use App\Filament\Negocio\Resources\Promocions\Pages\ListPromocions;
use App\Filament\Negocio\Resources\Promocions\Schemas\PromocionForm;
use App\Filament\Negocio\Resources\Promocions\Tables\PromocionsTable;
use App\Models\Negocio;
use App\Models\Promocion;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Promociones por notificación a la app de los clientes. Las envía la refaccionaria;
 * una vez enviadas no se editan (quedan como historial).
 */
class PromocionResource extends Resource
{
    protected static ?string $model = Promocion::class;

    protected static ?string $tenantRelationshipName = 'promociones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $modelLabel = 'promoción';

    protected static ?string $pluralModelLabel = 'promociones';

    protected static ?string $slug = 'promociones';

    protected static string|UnitEnum|null $navigationGroup = 'Clientes';

    protected static ?int $navigationSort = 3;

    /** Solo los planes con el módulo "promociones" pueden enviarlas. */
    public static function canCreate(): bool
    {
        $negocio = Filament::getTenant();

        return $negocio instanceof Negocio && $negocio->tieneModulo('promociones');
    }

    public static function form(Schema $schema): Schema
    {
        return PromocionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PromocionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromocions::route('/'),
            'create' => CreatePromocion::route('/create'),
        ];
    }
}
