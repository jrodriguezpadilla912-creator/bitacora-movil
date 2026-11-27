<?php

namespace App\Filament\Admin\Resources\Pagos\Schemas;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\Suscripcion;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PagoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('suscripcion_id')
                    ->label('Suscripción')
                    ->relationship('suscripcion', 'id', fn ($query) => $query->with(['negocio', 'plan', 'periodo']))
                    ->getOptionLabelFromRecordUsing(fn (Suscripcion $s) => "#{$s->id} · {$s->negocio->nombre_negocio} · {$s->plan->nombre} {$s->periodo->nombre}")
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('monto')->numeric()->prefix('$')->required(),
                TextInput::make('moneda')->default('MXN')->length(3)->required(),
                Select::make('metodo')->label('Método')->options(MetodoPago::class)->required(),
                Select::make('estado')->options(EstadoPago::class)->default(EstadoPago::Pendiente)->required(),
                TextInput::make('referencia')->label('Referencia / folio'),
                DateTimePicker::make('pagado_en')->label('Fecha de pago'),
                Textarea::make('notas')->columnSpanFull(),
            ]);
    }
}
