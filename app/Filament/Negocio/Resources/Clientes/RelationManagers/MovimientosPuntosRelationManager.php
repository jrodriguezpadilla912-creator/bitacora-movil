<?php

namespace App\Filament\Negocio\Resources\Clientes\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Bitácora de puntos del cliente (solo lectura). Se suman o canjean con el botón "Puntos" de la ficha.
 */
class MovimientosPuntosRelationManager extends RelationManager
{
    protected static string $relationship = 'movimientosPuntos';

    protected static ?string $title = 'Bitácora de puntos';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Sin movimientos de puntos')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextColumn::make('concepto'),
                TextColumn::make('puntos')
                    ->numeric()
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').number_format($state)),
                TextColumn::make('usuario.name')->label('Registró')->placeholder('Automático'),
            ]);
    }
}
