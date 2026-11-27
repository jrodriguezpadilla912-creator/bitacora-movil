<?php

use App\Filament\Negocio\Pages\MiSuscripcion;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Página pública con los planes de la plataforma.
Route::get('/', function (Request $request) {
    $periodos = Periodo::where('activo', true)->orderBy('meses')->get();
    $meses = (int) $request->query('meses', $periodos->last()?->meses);

    $planes = Plan::where('activo', true)
        ->orderBy('orden')
        ->with(['modulos', 'precios' => fn ($q) => $q->where('activo', true)->with('periodo')])
        ->get();

    return view('inicio', compact('periodos', 'meses', 'planes'));
})->name('inicio');

// Portal de Stripe: el negocio cambia tarjeta, descarga facturas o cancela.
Route::get('/negocio/{negocio:slug}/portal-pagos', function (Request $request, Negocio $negocio) {
    abort_unless($request->user()->canAccessTenant($negocio), 403);
    abort_unless($negocio->stripe_id, 404);

    return $negocio->redirectToBillingPortal(MiSuscripcion::getUrl(panel: 'negocio', tenant: $negocio));
})->middleware('auth')->name('negocio.portal-pagos');
