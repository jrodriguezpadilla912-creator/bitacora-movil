<?php

namespace App\Filament\Admin\Resources\Suscripcions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SuscripcionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('negocio.nombre_negocio')
                    ->label('Negocio'),
                TextEntry::make('plan.nombre')
                    ->label('Plan'),
                TextEntry::make('periodo.nombre')
                    ->label('Periodo'),
                TextEntry::make('precio')
                    ->numeric(),
                TextEntry::make('moneda'),
                TextEntry::make('estado')
                    ->badge(),
                TextEntry::make('fecha_inicio')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('fecha_fin')
                    ->date()
                    ->placeholder('-'),
                IconEntry::make('renovacion_automatica')
                    ->boolean(),
                TextEntry::make('cancelada_en')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('notas')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
