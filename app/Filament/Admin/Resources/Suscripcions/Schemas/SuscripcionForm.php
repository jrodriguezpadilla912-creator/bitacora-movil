<?php

namespace App\Filament\Admin\Resources\Suscripcions\Schemas;

use App\Models\PlanPrecio;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SuscripcionForm
{
    public static function configure(Schema $schema): Schema
    {
        $actualizarPrecio = function (Get $get, Set $set) {
            $precio = PlanPrecio::query()
                ->where('plan_id', $get('plan_id'))
                ->where('periodo_id', $get('periodo_id'))
                ->where('activo', true)
                ->first();

            $set('precio', $precio?->precio);
            $set('moneda', $precio?->moneda ?? 'MXN');
        };

        return $schema
            ->components([
                Section::make('Contratación')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('negocio_id')
                            ->label('Negocio')
                            ->relationship('negocio', 'nombre_negocio')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('plan_id')
                            ->label('Plan')
                            ->relationship('plan', 'nombre', fn ($query) => $query->where('activo', true)->orderBy('orden'))
                            ->live()
                            ->afterStateUpdated($actualizarPrecio)
                            ->required(),
                        Select::make('periodo_id')
                            ->label('Periodo')
                            ->relationship('periodo', 'nombre', fn ($query) => $query->where('activo', true)->orderBy('meses'))
                            ->live()
                            ->afterStateUpdated($actualizarPrecio)
                            ->required(),
                        TextInput::make('precio')
                            ->numeric()
                            ->prefix('$')
                            ->helperText('Se llena con el precio del plan; puedes aplicar un descuento.')
                            ->required(),
                        TextInput::make('moneda')->default('MXN')->length(3)->required(),
                        Toggle::make('renovacion_automatica')->label('Renovación automática')->inline(false),
                    ]),
                Section::make('Vigencia')
                    ->description('Se calcula sola al registrar el pago. Edítala solo para correcciones.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visibleOn('edit')
                    ->schema([
                        DatePicker::make('fecha_inicio')->label('Inicio'),
                        DatePicker::make('fecha_fin')->label('Fin')->afterOrEqual('fecha_inicio'),
                    ]),
                Textarea::make('notas')->columnSpanFull(),
            ]);
    }
}
