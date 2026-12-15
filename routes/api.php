<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvisoController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\CitaController;
use App\Http\Controllers\Api\V1\DispositivoController;
use App\Http\Controllers\Api\V1\MembresiaController;
use App\Http\Controllers\Api\V1\NegocioController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PuntosController;
use App\Http\Controllers\Api\V1\RefaccionController;
use App\Http\Middleware\AsegurarClienteApp;
use Illuminate\Support\Facades\Route;

/*
| API de la app móvil de los clientes finales (transportistas).
| Autenticación con tokens Bearer (Laravel Sanctum). Todas las respuestas son JSON.
*/

Route::prefix('v1')->name('api.')->middleware('throttle:60,1')->group(function () {
    // Públicas: el cliente escribe el código de su refaccionaria.
    Route::get('negocios/{negocio:slug}', [NegocioController::class, 'show'])->name('negocios.show');
    Route::post('negocios/{negocio:slug}/registro', [AuthController::class, 'registro'])->middleware('throttle:10,1')->name('registro');
    Route::post('negocios/{negocio:slug}/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    // Cliente con sesión iniciada.
    Route::middleware(['auth:sanctum', AsegurarClienteApp::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('yo', [PerfilController::class, 'show'])->name('yo');
        Route::patch('yo', [PerfilController::class, 'update'])->name('yo.update');

        Route::get('servicios', [CatalogoController::class, 'servicios'])->name('servicios');
        Route::get('disponibilidad', [CatalogoController::class, 'disponibilidad'])->name('disponibilidad');
        Route::get('refacciones', [RefaccionController::class, 'index'])->name('refacciones.index');

        Route::get('citas', [CitaController::class, 'index'])->name('citas.index');
        Route::post('citas', [CitaController::class, 'store'])->middleware('throttle:20,1')->name('citas.store');
        Route::get('citas/{cita}', [CitaController::class, 'show'])->name('citas.show');
        Route::post('citas/{cita}/cancelar', [CitaController::class, 'cancelar'])->name('citas.cancelar');

        Route::get('membresia', [MembresiaController::class, 'show'])->name('membresia');
        Route::get('puntos', [PuntosController::class, 'index'])->name('puntos');

        Route::post('dispositivos', [DispositivoController::class, 'store'])->name('dispositivos.store');
        Route::post('dispositivos/quitar', [DispositivoController::class, 'destroy'])->name('dispositivos.destroy');

        Route::get('avisos', [AvisoController::class, 'index'])->name('avisos.index');
        Route::post('avisos/leer-todos', [AvisoController::class, 'leerTodos'])->name('avisos.leer-todos');
        Route::post('avisos/{aviso}/leer', [AvisoController::class, 'leer'])->name('avisos.leer');
    });
});
