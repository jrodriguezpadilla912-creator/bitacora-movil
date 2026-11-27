<?php

namespace App\Filament\Negocio\Resources\PlanMembresias\Tables;

use App\Enums\EstadoMembresia;
use App\Models\PlanMembresia;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PlanMembresiasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->reorderable('orden')
            ->emptyStateHeading('Aún no tienes planes de membresía')
            ->emptyStateDescription('Crea planes como "Transportista" o "Flotilla" con descuentos y puntos extra para tus clientes frecuentes.')
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('nombre')->searchable(),
                TextColumn::make('precio')
                    ->money('MXN')
                    ->description(fn (PlanMembresia $record): string => 'por '.$record->duracionTexto()),
                TextColumn::make('descuento_refacciones')->label('Desc. refacciones')->suffix('%'),
                TextColumn::make('descuento_servicios')->label('Desc. servicios')->suffix('%'),
                TextColumn::make('multiplicador_puntos')->label('Puntos')->prefix('x'),
                TextColumn::make('activas_count')
                    ->label('Miembros activos')
                    ->counts(['membresias as activas_count' => fn ($query) => $query->where('estado', EstadoMembresia::Activa)]),
                ToggleColumn::make('activo')->label('Se vende'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
