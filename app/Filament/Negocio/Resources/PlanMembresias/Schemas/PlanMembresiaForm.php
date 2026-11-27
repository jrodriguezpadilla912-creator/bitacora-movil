<?php

namespace App\Filament\Negocio\Resources\PlanMembresias\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanMembresiaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Plan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->placeholder('Ej. Transportista, Flotilla, Premium')
                            ->required()
                            ->maxLength(100),
                        ColorPicker::make('color')
                            ->label('Color de la tarjeta en la app')
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->columnSpanFull(),
                        TextInput::make('precio')
                            ->numeric()
                            ->prefix('$')
                            ->suffix('MXN')
                            ->minValue(0)
                            ->required(),
                        Select::make('duracion_meses')
                            ->label('Duración')
                            ->options([1 => '1 mes', 3 => '3 meses', 6 => '6 meses', 12 => '1 año'])
                            ->default(1)
                            ->required(),
                        Toggle::make('activo')
                            ->label('Se puede vender')
                            ->default(true)
                            ->inline(false),
                        TextInput::make('orden')->numeric()->default(0),
                    ]),
                Section::make('Beneficios')
                    ->columns(3)
                    ->schema([
                        TextInput::make('descuento_refacciones')
                            ->label('Descuento en refacciones')
                            ->numeric()->minValue(0)->maxValue(100)->suffix('%')->default(0),
                        TextInput::make('descuento_servicios')
                            ->label('Descuento en mano de obra')
                            ->numeric()->minValue(0)->maxValue(100)->suffix('%')->default(0),
                        Select::make('multiplicador_puntos')
                            ->label('Puntos por visita')
                            ->options(['1.0' => 'Normal (x1)', '1.5' => 'x1.5', '2.0' => 'Doble (x2)', '3.0' => 'Triple (x3)'])
                            ->default('1.0')
                            ->required(),
                        TagsInput::make('beneficios')
                            ->label('Otros beneficios')
                            ->placeholder('Escribe un beneficio y presiona Enter')
                            ->helperText('Ej. "1 diagnóstico gratis al mes", "Atención prioritaria", "Lavado de unidad".')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
