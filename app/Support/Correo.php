<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía un correo sin interrumpir el proceso si el servicio de correo falla.
 * Un registro, un pago o una cancelación nunca deben fallar por un correo:
 * el error queda en storage/logs/laravel.log para revisarlo.
 */
class Correo
{
    public static function enviar(object $destino, Notification $correo): bool
    {
        try {
            $destino->notify($correo);

            return true;
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el correo '.class_basename($correo), [
                'destino' => method_exists($destino, 'routeNotificationFor') ? $destino->routeNotificationFor('mail') : null,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
