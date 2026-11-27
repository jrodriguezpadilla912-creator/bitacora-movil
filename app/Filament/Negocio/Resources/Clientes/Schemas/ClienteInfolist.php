<?php

namespace App\Filament\Negocio\Resources\Clientes\Schemas;

use App\Models\Cliente;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClienteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Membresía y puntos')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('membresiaActiva.plan.nombre')
                            ->label('Membresía')
                            ->badge()
                            ->color('success')
                            ->placeholder('Sin membresía'),
                        TextEntry::make('membresiaActiva.fecha_fin')
                            ->label('Vigente hasta')
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('beneficios')
                            ->label('Beneficios')
                            ->state(function (Cliente $record): ?string {
                                $plan = $record->membresiaActiva?->plan;

                                return $plan
                                    ? "{$plan->descuento_refacciones}% refacciones · {$plan->descuento_servicios}% servicios · puntos x{$plan->multiplicador_puntos}"
                                    : null;
                            })
                            ->placeholder('—'),
                        TextEntry::make('visitas_count')
                            ->label('Visitas al taller')
                            ->state(fn (Cliente $record): int => $record->visitas()->count()),
                        TextEntry::make('saldo_puntos')
                            ->label('Puntos')
                            ->state(fn (Cliente $record): int => $record->saldoPuntos())
                            ->numeric()
                            ->size('lg')
                            ->weight('bold'),
                    ]),
                Section::make('Datos')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('nombre'),
                        TextEntry::make('email')->label('Correo')->copyable(),
                        TextEntry::make('telefono')->label('Teléfono')->placeholder('—'),
                        TextEntry::make('empresa')->label('Empresa o flotilla')->placeholder('—'),
                        TextEntry::make('unidad')->placeholder('—'),
                        IconEntry::make('activo')->label('Puede usar la app')->boolean(),
                        TextEntry::make('notas')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('created_at')->label('Cliente desde')->date('d/m/Y'),
                    ]),
            ]);
    }
}
