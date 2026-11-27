<?php

namespace App\Filament\Admin\Resources\Plans\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del plan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, ?string $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Identificador')
                            ->helperText('Identificador interno del plan (también se usa en Stripe).')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->columnSpanFull(),
                        TextInput::make('orden')->numeric()->default(0)->required(),
                        Toggle::make('activo')->default(true),
                    ]),
                Section::make('Límites del plan')
                    ->description('Deja vacío para ilimitado.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('max_empleados')->label('Empleados / mecánicos')->numeric()->minValue(1),
                        TextInput::make('max_clientes')->label('Clientes finales')->numeric()->minValue(1),
                        TextInput::make('max_servicios')->label('Servicios en catálogo')->numeric()->minValue(1),
                    ]),
                Section::make('Módulos incluidos')
                    ->schema([
                        CheckboxList::make('modulos')
                            ->hiddenLabel()
                            ->relationship('modulos', 'nombre')
                            ->columns(3)
                            ->bulkToggleable(),
                    ]),
                Section::make('Precios por periodo')
                    ->schema([
                        Repeater::make('precios')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(4)
                            ->addActionLabel('Agregar precio')
                            ->schema([
                                Select::make('periodo_id')
                                    ->label('Periodo')
                                    ->relationship('periodo', 'nombre')
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                TextInput::make('precio')->numeric()->prefix('$')->required()->minValue(0),
                                TextInput::make('moneda')->default('MXN')->length(3)->required(),
                                Toggle::make('activo')->default(true)->inline(false),
                            ]),
                    ]),
            ]);
    }
}
