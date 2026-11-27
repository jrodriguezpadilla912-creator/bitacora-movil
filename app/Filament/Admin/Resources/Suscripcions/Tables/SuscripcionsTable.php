<?php

namespace App\Filament\Admin\Resources\Suscripcions\Tables;

use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Models\Suscripcion;
use App\Services\SuscripcionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SuscripcionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('negocio.nombre_negocio')->label('Negocio')->searchable()->sortable(),
                TextColumn::make('plan.nombre')->label('Plan')->badge(),
                TextColumn::make('periodo.nombre')->label('Periodo'),
                TextColumn::make('precio')->money(fn (Suscripcion $record) => $record->moneda)->sortable(),
                TextColumn::make('estado')->badge()->sortable(),
                TextColumn::make('fecha_inicio')->label('Inicio')->date('d/m/Y')->sortable(),
                TextColumn::make('fecha_fin')->label('Fin')->date('d/m/Y')->sortable(),
                IconColumn::make('renovacion_automatica')->label('Auto')->boolean()->toggleable(),
                TextColumn::make('created_at')->label('Creada')->dateTime('d/m/Y H:i')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('estado')->options(EstadoSuscripcion::class),
                SelectFilter::make('plan')->relationship('plan', 'nombre'),
                SelectFilter::make('periodo')->relationship('periodo', 'nombre'),
            ])
            ->recordActions([
                Action::make('registrarPago')
                    ->label('Registrar pago')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Suscripcion $record) => $record->estado === EstadoSuscripcion::Pendiente)
                    ->schema([
                        Select::make('metodo')->label('Método')->options(MetodoPago::class)->required(),
                        TextInput::make('monto')->numeric()->prefix('$')
                            ->default(fn (Suscripcion $record) => $record->precio)->required(),
                        TextInput::make('referencia')->label('Referencia / folio'),
                    ])
                    ->action(function (Suscripcion $record, array $data, SuscripcionService $servicio) {
                        $servicio->registrarPago($record, MetodoPago::from($data['metodo'] instanceof MetodoPago ? $data['metodo']->value : $data['metodo']), $data['referencia'] ?? null, (float) $data['monto']);
                        $record->refresh();

                        Notification::make()
                            ->title('Pago registrado: suscripción activa')
                            ->body("Vigente del {$record->fecha_inicio->format('d/m/Y')} al {$record->fecha_fin->format('d/m/Y')}.")
                            ->success()
                            ->send();
                    }),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Action::make('suspender')
                        ->label('Suspender')
                        ->icon('heroicon-o-pause-circle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Suscripcion $record) => $record->estado === EstadoSuscripcion::Activa)
                        ->action(fn (Suscripcion $record) => $record->update(['estado' => EstadoSuscripcion::Suspendida])),
                    Action::make('reactivar')
                        ->label('Reactivar')
                        ->icon('heroicon-o-play-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (Suscripcion $record) => $record->estado === EstadoSuscripcion::Suspendida)
                        ->action(fn (Suscripcion $record) => $record->update(['estado' => EstadoSuscripcion::Activa])),
                    Action::make('cancelar')
                        ->label('Cancelar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Suscripcion $record) => in_array($record->estado, [EstadoSuscripcion::Pendiente, EstadoSuscripcion::Activa, EstadoSuscripcion::Suspendida], true))
                        ->action(fn (Suscripcion $record, SuscripcionService $servicio) => $servicio->cancelar($record)),
                ]),
            ]);
    }
}
