<?php

namespace App\Filament\Negocio\Resources\Servicios\Schemas;

use App\Models\Refaccion;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServicioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del servicio')
                            ->placeholder('Ej. Cambio de balatas')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('activo')
                            ->label('Disponible para agendar')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->placeholder('Qué incluye, para qué tipo de unidad, etc.')
                            ->columnSpanFull(),
                        Select::make('duracion_minutos')
                            ->label('Duración aproximada')
                            ->options([
                                30 => '30 minutos',
                                45 => '45 minutos',
                                60 => '1 hora',
                                90 => '1 hora 30 minutos',
                                120 => '2 horas',
                                180 => '3 horas',
                                240 => '4 horas',
                                480 => 'Día completo (8 horas)',
                            ])
                            ->default(60)
                            ->helperText('Se usa para calcular los horarios disponibles en la agenda.')
                            ->required(),
                        TextInput::make('precio')
                            ->label('Precio de mano de obra')
                            ->numeric()
                            ->prefix('$')
                            ->suffix('MXN')
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Sin refacciones. Pon 0 si se cotiza en el taller.')
                            ->required(),
                        TextInput::make('orden')
                            ->label('Orden en la app')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Refacciones que lleva')
                    ->description('Al agendar este servicio, el cliente verá estas piezas con su precio y la tienda las apartará de la existencia.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('piezas')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel('Agregar refacción')
                            ->schema([
                                Select::make('refaccion_id')
                                    ->label('Refacción')
                                    ->options(fn (): array => Filament::getTenant()->refacciones()
                                        ->where('activo', true)
                                        ->orderBy('nombre')
                                        ->get()
                                        ->mapWithKeys(fn (Refaccion $refaccion): array => [
                                            $refaccion->id => $refaccion->nombre
                                                .($refaccion->numero_parte ? " ({$refaccion->numero_parte})" : '')
                                                .' · $'.number_format((float) $refaccion->precio, 2),
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('cantidad')
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(999)
                                    ->default(1)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }
}
