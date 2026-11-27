<?php

namespace App\Filament\Negocio\Pages;

use App\Models\Negocio;
use App\Models\Pago;
use App\Models\Suscripcion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class MiSuscripcion extends Page
{
    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Suscripción';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Mi suscripción';

    protected static ?string $title = 'Mi suscripción';

    protected string $view = 'filament.negocio.mi-suscripcion';

    #[Computed]
    public function negocio(): Negocio
    {
        return Filament::getTenant();
    }

    #[Computed]
    public function suscripcion(): ?Suscripcion
    {
        return $this->negocio->suscripcionActiva()->with(['plan.modulos', 'periodo'])->first();
    }

    /** Última suscripción aunque ya no esté vigente (para mostrar el motivo). */
    #[Computed]
    public function ultima(): ?Suscripcion
    {
        return $this->negocio->suscripciones()->with(['plan', 'periodo'])->latest('id')->first();
    }

    /** @return Collection<int, Pago> */
    #[Computed]
    public function pagos(): Collection
    {
        return Pago::whereIn('suscripcion_id', $this->negocio->suscripciones()->select('id'))
            ->latest('id')
            ->limit(24)
            ->get();
    }

    public function mount(): void
    {
        if (request()->boolean('pago_ok')) {
            Notification::make()
                ->title('¡Gracias! Estamos confirmando tu pago.')
                ->body('En unos segundos tu suscripción aparecerá activa. Si no, recarga la página.')
                ->success()
                ->persistent()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('portal')
                ->label('Métodos de pago y facturas')
                ->icon(Heroicon::OutlinedCreditCard)
                ->color('gray')
                ->visible(fn () => filled($this->negocio->stripe_id))
                ->url(fn () => route('negocio.portal-pagos', $this->negocio)),
            Action::make('planes')
                ->label(fn () => $this->suscripcion ? 'Cambiar de plan' : 'Contratar un plan')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->url(Planes::getUrl()),
        ];
    }
}
