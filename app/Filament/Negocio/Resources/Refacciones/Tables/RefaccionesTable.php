<?php

namespace App\Filament\Negocio\Resources\Refacciones\Tables;

use App\Models\Refaccion;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RefaccionesTable
{
    /** Con esta existencia o menos, la pieza se marca como "por agotarse". */
    public const int POCA_EXISTENCIA = 3;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->emptyStateHeading('Aún no tienes refacciones')
            ->emptyStateDescription('Agrega las piezas que vendes; luego asígnalas a tus servicios.')
            ->columns([
                ImageColumn::make('foto_path')
                    ->label('')
                    ->disk('publico')
                    ->square(),
                TextColumn::make('nombre')
                    ->searchable(['nombre', 'numero_parte', 'marca'])
                    ->sortable()
                    ->description(fn (Refaccion $record): ?string => collect([$record->numero_parte, $record->marca])->filter()->implode(' · ') ?: null),
                TextColumn::make('categoria')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('precio')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('existencia')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= self::POCA_EXISTENCIA => 'warning',
                        default => 'success',
                    })
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'Agotada' : "{$state} pzas"),
                TextColumn::make('servicios_count')
                    ->label('Servicios que la usan')
                    ->counts('servicios'),
                ToggleColumn::make('activo')
                    ->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('categoria')
                    ->label('Categoría')
                    ->options(fn (): array => Filament::getTenant()->refacciones()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria', 'categoria')->all()),
                Filter::make('por_agotarse')
                    ->label('Por agotarse')
                    ->query(fn (Builder $query): Builder => $query->where('existencia', '<=', self::POCA_EXISTENCIA)),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
