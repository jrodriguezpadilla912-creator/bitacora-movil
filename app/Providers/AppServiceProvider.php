<?php

namespace App\Providers;

use App\Http\Responses\CerrarSesionResponse;
use App\Models\Negocio;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Las suscripciones de Stripe pertenecen al negocio (Negocio), no al usuario.
        Cashier::useCustomerModel(Negocio::class);
    }

    public function boot(): void
    {
        // Se registra en boot() para reemplazar la respuesta que Filament registra por defecto.
        $this->app->bind(LogoutResponse::class, CerrarSesionResponse::class);

        // En producción todos los enlaces (correos, logos, Stripe) salen con https.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Los webhooks de Stripe los procesa App\Listeners\ProcesarWebhookStripe
        // (Laravel lo registra automáticamente).
    }
}
