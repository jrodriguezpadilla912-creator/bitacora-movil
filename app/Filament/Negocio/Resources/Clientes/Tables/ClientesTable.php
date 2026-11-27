<?php

namespace App\Filament\Negocio\Resources\Clientes\Tables;

use App\Enums\EstadoMembresia;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('membresiaActiva.plan')
                ->withSum('movimientosPuntos as puntos', 'puntos'))
            ->emptyStateHeading('Aún no tienes clientes')
            ->emptyStateDescription('Agrégalos aquí o comparte el código de tu negocio para que se registren desde la app.')
            ->columns([
                TextColumn::make('nombre')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record): ?string => $record->empresa),
                TextColumn::make('telefono')->label('Teléfono')->searchable(),
                TextColumn::make('unidad')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('membresiaActiva.plan.nombre')
                    ->label('Membresía')
                    ->badge()
                    ->color('success')
                    ->placeholder('—'),
                TextColumn::make('membresiaActiva.fecha_fin')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('puntos')
                    ->numeric()
                    ->default(0)
                    ->sortable(),
                IconColumn::make('activo')->label('App')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('con_membresia')
                    ->label('Membresía')
                    ->trueLabel('Con membresía activa')
                    ->falseLabel('Sin membresía')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('membresias', fn ($m) => $m->where('estado', EstadoMembresia::Activa)),
                        false: fn (Builder $query) => $query->whereDoesntHave('membresias', fn ($m) => $m->where('estado', EstadoMembresia::Activa)),
                    ),
                SelectFilter::make('plan')
                    ->label('Plan de membresía')
                    ->options(fn (): array => Filament::getTenant()->planesMembresia()->pluck('nombre', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $planId) => $q->whereHas('membresias', fn ($m) => $m
                            ->where('estado', EstadoMembresia::Activa)
                            ->where('plan_membresia_id', $planId)),
                    )),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
