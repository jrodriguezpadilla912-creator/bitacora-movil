<?php

namespace App\Filament\Negocio\Pages;

use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\PlanPrecio;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Throwable;

class Planes extends Page
{
    protected static ?int $navigationSort = 2;

    protected static string|\UnitEnum|null $navigationGroup = 'Suscripción';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Planes';

    protected static ?string $title = 'Elige tu plan';

    protected string $view = 'filament.negocio.planes';

    #[Url]
    public ?int $meses = null;

    public function mount(): void
    {
        $this->meses ??= $this->periodos->last()?->meses;
    }

    #[Computed]
    public function negocio(): Negocio
    {
        return Filament::getTenant();
    }

    /** @return Collection<int, Periodo> */
    #[Computed]
    public function periodos(): Collection
    {
        return Periodo::where('activo', true)->orderBy('meses')->get();
    }

    /** @return Collection<int, Plan> */
    #[Computed]
    public function planes(): Collection
    {
        return Plan::where('activo', true)
            ->orderBy('orden')
            ->with(['modulos', 'precios' => fn ($q) => $q->where('activo', true)->with('periodo')])
            ->get();
    }

    /** Precio que el negocio paga hoy en Stripe (para marcar "Plan actual"). */
    #[Computed]
    public function precioActualStripe(): ?string
    {
        return $this->negocio->subscription('default')?->valid()
            ? $this->negocio->subscription('default')->stripe_price
            : null;
    }

    public function contratar(int $precioId)
    {
        $precio = PlanPrecio::with(['plan', 'periodo'])->where('activo', true)->findOrFail($precioId);

        if (! $precio->stripe_price_id) {
            Notification::make()->title('Este plan aún no está disponible para pago en línea.')->danger()->send();

            return null;
        }

        $actual = $this->negocio->subscription('default');

        try {
            // Ya tiene suscripción en Stripe → cambiar de plan (cobra/abona la diferencia al momento).
            if ($actual?->valid()) {
                if ($actual->stripe_price === $precio->stripe_price_id) {
                    return null;
                }

                $actual->swapAndInvoice($precio->stripe_price_id);

                Notification::make()
                    ->title("Cambiaste al plan {$precio->plan->nombre} ({$precio->periodo->nombre}).")
                    ->success()
                    ->send();

                return $this->redirect(MiSuscripcion::getUrl());
            }

            // Primera contratación → página de pago segura de Stripe.
            $checkout = $this->negocio
                ->newSubscription('default', $precio->stripe_price_id)
                ->allowPromotionCodes()
                ->checkout([
                    'success_url' => MiSuscripcion::getUrl(['pago_ok' => 1]),
                    'cancel_url' => static::getUrl(['meses' => $precio->periodo->meses]),
                    'locale' => 'es-419',
                ]);

            return $this->redirect($checkout->url);
        } catch (IncompletePayment $e) {
            return $this->redirect(route('cashier.payment', [$e->payment->id, 'redirect' => MiSuscripcion::getUrl()]));
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('No pudimos iniciar el pago')
                ->body('Intenta de nuevo en unos minutos.')
                ->danger()
                ->send();

            return null;
        }
    }
}
