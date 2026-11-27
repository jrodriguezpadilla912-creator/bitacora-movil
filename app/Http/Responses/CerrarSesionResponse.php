<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Al cerrar sesión en cualquier panel (administración o negocio) se regresa a la página principal.
 */
class CerrarSesionResponse implements LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('inicio');
    }
}
