<?php

namespace App\Filament\Admin\Resources\Negocios\Schemas;

use App\Models\Negocio;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NegocioInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Plataforma')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('slug')
                            ->label('Código del negocio')
                            ->helperText('Sus clientes lo usan para entrar a la app.')
                            ->copyable()
                            ->fontFamily('mono'),
                        TextEntry::make('suscripcionActiva.plan.nombre')
                            ->label('Plan vigente')
                            ->badge()
                            ->placeholder('Sin suscripción vigente'),
                        TextEntry::make('suscripcionActiva.fecha_fin')
                            ->label('Vigente hasta')
                            ->date('d/m/Y')
                            ->placeholder('-'),
                    ]),
                Section::make('Datos del negocio')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('nombre_negocio')->label('Negocio'),
                        TextEntry::make('razon_social')->label('Razón social')->placeholder('-'),
                        TextEntry::make('rfc')->label('RFC')->placeholder('-'),
                        TextEntry::make('contacto_nombre')->label('Contacto'),
                        TextEntry::make('email')->label('Correo'),
                        TextEntry::make('telefono')->label('Teléfono')->placeholder('-'),
                        TextEntry::make('direccion')->label('Dirección')->placeholder('-'),
                        TextEntry::make('ciudad')->placeholder('-'),
                        TextEntry::make('estado')->placeholder('-'),
                        IconEntry::make('activo')->boolean(),
                        TextEntry::make('notas')->placeholder('-')->columnSpanFull(),
                        TextEntry::make('deleted_at')
                            ->label('Eliminado')
                            ->dateTime()
                            ->visible(fn (Negocio $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
