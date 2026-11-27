<?php

namespace App\Filament\Negocio\Resources\Citas\Tables;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Resources\Citas\AccionesCita;
use App\Models\Cita;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CitasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('inicio')
            ->modifyQueryUsing(fn ($query) => $query->with(['cliente', 'servicio', 'empleado']))
            ->emptyStateHeading('No hay citas aquí')
            ->emptyStateDescription('Agenda una desde el botón "Agendar cita" o espera las que lleguen desde la app.')
            ->columns([
                TextColumn::make('inicio')
                    ->label('Fecha y hora')
                    ->dateTime('D d/m · H:i')
                    ->description(fn (Cita $record): string => 'hasta '.$record->fin->format('H:i'))
                    ->sortable(),
                TextColumn::make('cliente.nombre')
                    ->label('Cliente')
                    ->searchable()
                    ->description(fn (Cita $record): ?string => $record->cliente->unidad),
                TextColumn::make('servicio.nombre')->label('Servicio')->searchable(),
                TextColumn::make('empleado.nombre')->label('Mecánico')->placeholder('Sin asignar'),
                TextColumn::make('estado')->badge()->sortable(),
                TextColumn::make('origen')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'app' ? 'App' : 'Panel')
                    ->toggleable(),
                TextColumn::make('precio')->money('MXN')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('estado')->options(EstadoCita::class)->multiple(),
                SelectFilter::make('empleado')->label('Mecánico')->relationship('empleado', 'nombre'),
                SelectFilter::make('servicio')->relationship('servicio', 'nombre'),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(AccionesCita::todas()),
            ]);
    }
}
