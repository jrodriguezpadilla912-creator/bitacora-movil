<?php

namespace App\Filament\Negocio\Resources\Citas\Schemas;

use App\Filament\Negocio\Resources\Clientes\ClienteResource;
use App\Models\Cita;
use App\Models\CitaRefaccion;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CitaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cita')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('estado')->badge(),
                        TextEntry::make('inicio')->label('Fecha y hora')->dateTime('l d/m/Y · H:i'),
                        TextEntry::make('fin')->label('Termina aprox.')->time('H:i'),
                        TextEntry::make('servicio.nombre')->label('Servicio'),
                        TextEntry::make('empleado.nombre')->label('Mecánico')->placeholder('Sin asignar'),
                        TextEntry::make('precio')->label('Mano de obra')->money('MXN'),
                        TextEntry::make('notas_cliente')->label('Lo que reporta el cliente')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('notas_taller')->label('Notas del taller')->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make('Refacciones a preparar')
                    ->description(fn (Cita $record): string => 'Piezas $'.number_format($record->totalRefacciones(), 2)
                        .' · Total estimado con mano de obra $'.number_format($record->totalEstimado(), 2).' MXN')
                    ->columnSpanFull()
                    ->visible(fn (Cita $record): bool => $record->refacciones->isNotEmpty())
                    ->schema([
                        RepeatableEntry::make('refacciones')
                            ->hiddenLabel()
                            ->columns(4)
                            ->schema([
                                TextEntry::make('nombre')
                                    ->label('Refacción')
                                    ->formatStateUsing(fn (CitaRefaccion $record): string => $record->nombre
                                        .($record->numero_parte ? " ({$record->numero_parte})" : '')),
                                TextEntry::make('cantidad')->label('Cantidad'),
                                TextEntry::make('subtotal')
                                    ->label('Importe')
                                    ->state(fn (CitaRefaccion $record): ?float => $record->estado->seCobra() ? $record->subtotal() : null)
                                    ->money('MXN')
                                    ->placeholder('—'),
                                TextEntry::make('estado')->badge(),
                            ]),
                    ]),
                Section::make('Cliente')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('cliente.nombre')
                            ->label('Nombre')
                            ->url(fn (Cita $record): string => ClienteResource::getUrl('view', ['record' => $record->cliente_id])),
                        TextEntry::make('cliente.telefono')->label('Teléfono')->placeholder('—'),
                        TextEntry::make('cliente.unidad')->label('Unidad')->placeholder('—'),
                        TextEntry::make('cliente.membresiaActiva.plan.nombre')->label('Membresía')->badge()->placeholder('Sin membresía'),
                    ]),
                Section::make('Seguimiento')
                    ->columns(4)
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('origen')->formatStateUsing(fn (string $state): string => $state === 'app' ? 'App del cliente' : 'Panel del taller'),
                        TextEntry::make('confirmada_en')->label('Confirmada')->dateTime('d/m H:i')->placeholder('—'),
                        TextEntry::make('terminada_en')->label('Terminada')->dateTime('d/m H:i')->placeholder('—'),
                        TextEntry::make('puntos_otorgados')->label('Puntos otorgados'),
                        TextEntry::make('motivo_cancelacion')->label('Motivo de cancelación')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
