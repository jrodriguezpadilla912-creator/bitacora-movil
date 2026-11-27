<?php

namespace App\Filament\Negocio\Resources\Citas\Pages;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Pages\Agenda;
use App\Filament\Negocio\Resources\Citas\CitaResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListCitas extends ListRecords
{
    protected static string $resource = CitaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tablero')
                ->label('Ver tablero del día')
                ->icon(Heroicon::OutlinedViewColumns)
                ->color('gray')
                ->url(Agenda::getUrl()),
            CreateAction::make()->label('Agendar cita'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('inicio', today())),
            'proximas' => Tab::make('Próximas')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('inicio', '>=', today())
                    ->whereIn('estado', [EstadoCita::Pendiente, EstadoCita::Confirmada, EstadoCita::EnServicio])),
            'por_confirmar' => Tab::make('Por confirmar')
                ->badge(fn (): ?int => CitaResource::getNavigationBadge() ? (int) CitaResource::getNavigationBadge() : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', EstadoCita::Pendiente)),
            'historial' => Tab::make('Historial')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('inicio', '<', today())),
            'todas' => Tab::make('Todas'),
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return 'proximas';
    }
}
