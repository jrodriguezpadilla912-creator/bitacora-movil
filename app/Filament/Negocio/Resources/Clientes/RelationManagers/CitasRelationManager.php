<?php

namespace App\Filament\Negocio\Resources\Clientes\RelationManagers;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Resources\Citas\CitaResource;
use App\Models\Cita;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Historial de citas y visitas (citas terminadas) del cliente.
 */
class CitasRelationManager extends RelationManager
{
    protected static string $relationship = 'citas';

    protected static ?string $title = 'Citas y visitas';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('inicio', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['servicio', 'empleado']))
            ->emptyStateHeading('Sin citas todavía')
            ->headerActions([
                Action::make('agendar')
                    ->label('Agendar cita')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => CitaResource::getUrl('create', ['cliente' => $this->getOwnerRecord()->getKey()])),
            ])
            ->columns([
                TextColumn::make('inicio')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextColumn::make('servicio.nombre')->label('Servicio'),
                TextColumn::make('empleado.nombre')->label('Mecánico')->placeholder('—'),
                TextColumn::make('estado')->badge(),
                TextColumn::make('puntos_otorgados')
                    ->label('Puntos')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : '—'),
                TextColumn::make('notas_taller')->label('Notas del taller')->limit(50)->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->options(EstadoCita::class),
            ])
            ->recordActions([
                Action::make('ver')
                    ->label('Ver')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Cita $record): string => CitaResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
