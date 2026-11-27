<?php

namespace App\Providers\Filament;

use App\Filament\Negocio\Pages\Auth\Registro;
use App\Filament\Negocio\Pages\MiSuscripcion;
use App\Filament\Negocio\Pages\PersonalizarNegocio;
use App\Http\Middleware\AplicarMarcaNegocio;
use App\Models\Negocio;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel de autoservicio para las refaccionarias: se registran, contratan,
 * pagan en línea y administran su taller, clientes y membresías.
 */
class NegocioPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('negocio')
            ->path('negocio')
            ->viteTheme('resources/css/filament/negocio/theme.css')
            ->login()
            ->passwordReset()
            ->registration(Registro::class)
            ->profile(isSimple: false)
            // Multi-tenant: cada refaccionaria trabaja en /negocio/{slug} y solo ve sus propios datos.
            ->tenant(Negocio::class, slugAttribute: 'slug')
            ->tenantProfile(PersonalizarNegocio::class)
            ->tenantMiddleware([AplicarMarcaNegocio::class], isPersistent: true)
            ->brandName(fn (): string => Filament::getTenant()?->nombre_negocio ?? config('app.name'))
            ->brandLogo(fn (): ?string => Filament::getTenant()?->logoUrl())
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Negocio/Resources'), for: 'App\Filament\Negocio\Resources')
            ->discoverPages(in: app_path('Filament/Negocio/Pages'), for: 'App\Filament\Negocio\Pages')
            ->pages([
                MiSuscripcion::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
