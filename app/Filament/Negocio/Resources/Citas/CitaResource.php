<?php

namespace App\Filament\Negocio\Resources\Citas;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Resources\Citas\Pages\CreateCita;
use App\Filament\Negocio\Resources\Citas\Pages\ListCitas;
use App\Filament\Negocio\Resources\Citas\Pages\ViewCita;
use App\Filament\Negocio\Resources\Citas\Schemas\CitaForm;
use App\Filament\Negocio\Resources\Citas\Schemas\CitaInfolist;
use App\Filament\Negocio\Resources\Citas\Tables\CitasTable;
use App\Models\Cita;
use App\Models\Negocio;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Citas del taller. No se editan: se mueven por su flujo con acciones (AccionesCita);
 * para cambiar la hora se cancela y se agenda otra.
 */
class CitaResource extends Resource
{
    protected static ?string $model = Cita::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'cita';

    protected static ?string $pluralModelLabel = 'citas';

    protected static string|UnitEnum|null $navigationGroup = 'Taller';

    protected static ?int $navigationSort = 1;

    public static function getRecordTitle(?Model $record): string
    {
        return $record ? "{$record->servicio->nombre} · {$record->inicio->format('d/m/Y H:i')}" : 'Cita';
    }

    /** Número de citas por confirmar en el menú. */
    public static function getNavigationBadge(): ?string
    {
        $negocio = Filament::getTenant();
        $pendientes = $negocio instanceof Negocio
            ? $negocio->citas()->where('estado', EstadoCita::Pendiente)->count()
            : 0;

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Citas por confirmar';
    }

    public static function form(Schema $schema): Schema
    {
        return CitaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CitaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CitasTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCitas::route('/'),
            'create' => CreateCita::route('/create'),
            'view' => ViewCita::route('/{record}'),
        ];
    }
}
