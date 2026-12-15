<?php

namespace App\Filament\Negocio\Resources\Servicios\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ServiciosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->reorderable('orden')
            ->emptyStateHeading('Aún no tienes servicios')
            ->emptyStateDescription('Agrega los servicios de taller que tus clientes podrán agendar desde la app.')
            ->columns([
                TextColumn::make('nombre')
                    ->searchable()
                    ->description(fn ($record): ?string => $record->descripcion),
                TextColumn::make('duracion_minutos')
                    ->label('Duración')
                    ->formatStateUsing(fn (int $state): string => $state >= 60
                        ? intdiv($state, 60).' h'.($state % 60 ? ' '.($state % 60).' min' : '')
                        : "{$state} min"),
                TextColumn::make('precio')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('empleados_count')
                    ->label('Mecánicos')
                    ->counts('empleados'),
                TextColumn::make('piezas_count')
                    ->label('Refacciones')
                    ->counts('piezas'),
                ToggleColumn::make('activo')
                    ->label('Disponible'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
