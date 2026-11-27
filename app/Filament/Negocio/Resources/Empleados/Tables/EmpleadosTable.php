<?php

namespace App\Filament\Negocio\Resources\Empleados\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class EmpleadosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->emptyStateHeading('Aún no tienes mecánicos')
            ->emptyStateDescription('Agrega a tu personal para asignarle las citas del taller.')
            ->columns([
                ImageColumn::make('foto_path')
                    ->label('')
                    ->disk('publico')
                    ->circular(),
                TextColumn::make('nombre')->searchable()->sortable(),
                TextColumn::make('puesto')->badge(),
                TextColumn::make('telefono')->label('Teléfono'),
                TextColumn::make('servicios.nombre')
                    ->label('Servicios')
                    ->badge()
                    ->limitList(3)
                    ->expandableLimitedList(),
                ToggleColumn::make('activo')->label('Recibe citas'),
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
