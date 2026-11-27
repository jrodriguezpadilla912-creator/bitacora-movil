<?php

namespace App\Filament\Admin\Resources\Negocios\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NegocioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Negocio')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre_negocio')->label('Nombre del negocio')->required(),
                        TextInput::make('razon_social')->label('Razón social'),
                        TextInput::make('rfc')->label('RFC')->maxLength(13),
                        Toggle::make('activo')
                            ->helperText('Si se desactiva, el negocio y la app de sus clientes dejan de funcionar aunque tenga suscripción.')
                            ->default(true),
                    ]),
                Section::make('Contacto')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contacto_nombre')->label('Nombre de contacto')->required(),
                        TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
                        TextInput::make('telefono')->label('Teléfono')->tel(),
                        TextInput::make('direccion')->label('Dirección'),
                        TextInput::make('ciudad'),
                        TextInput::make('estado'),
                        TextInput::make('codigo_postal')->label('Código postal'),
                    ]),
                Textarea::make('notas')->columnSpanFull(),
            ]);
    }
}
