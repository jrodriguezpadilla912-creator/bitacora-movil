<?php

namespace App\Filament\Negocio\Resources\Clientes\RelationManagers;

use App\Enums\EstadoMembresia;
use App\Models\Membresia;
use App\Services\MembresiaService;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Historial de membresías del cliente. Se asignan y renuevan con el botón de arriba de la ficha.
 */
class MembresiasRelationManager extends RelationManager
{
    protected static string $relationship = 'membresias';

    protected static ?string $title = 'Historial de membresías';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_inicio', 'desc')
            ->emptyStateHeading('Sin membresías')
            ->emptyStateDescription('Usa "Asignar membresía" arriba para darle un plan.')
            ->columns([
                TextColumn::make('plan.nombre')->label('Plan')->badge(),
                TextColumn::make('estado')->badge(),
                TextColumn::make('fecha_inicio')->label('Inicio')->date('d/m/Y'),
                TextColumn::make('fecha_fin')->label('Fin')->date('d/m/Y'),
                TextColumn::make('precio')->money('MXN'),
                TextColumn::make('metodo_pago')->label('Pago')->badge()->placeholder('—'),
                TextColumn::make('referencia')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('cancelar')
                    ->label('Cancelar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('El cliente perderá los beneficios de esta membresía desde hoy.')
                    ->visible(fn (Membresia $record): bool => in_array($record->estado, [EstadoMembresia::Activa, EstadoMembresia::Programada], true))
                    ->action(fn (Membresia $record, MembresiaService $servicio) => $servicio->cancelar($record)),
            ]);
    }
}
