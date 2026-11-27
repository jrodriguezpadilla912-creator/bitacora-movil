<?php

namespace App\Filament\Negocio\Resources\Promocions\Tables;

use App\Models\Promocion;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PromocionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aún no has enviado promociones')
            ->emptyStateDescription('Manda ofertas a la app de tus clientes: descuentos, temporadas, servicios nuevos.')
            ->columns([
                TextColumn::make('created_at')->label('Enviada')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('titulo')->label('Título')->searchable()->description(fn (Promocion $record): string => $record->mensaje),
                TextColumn::make('segmento')->label('Para')->formatStateUsing(fn (Promocion $record): string => $record->textoSegmento()),
                TextColumn::make('destinatarios')->label('Clientes')->numeric(),
                TextColumn::make('enviados_push')->label('Push enviados')->numeric(),
                TextColumn::make('leidos')
                    ->label('Leídas')
                    ->state(fn (Promocion $record): int => $record->avisos()->whereNotNull('leido_en')->count()),
            ]);
    }
}
