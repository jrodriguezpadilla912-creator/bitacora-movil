<?php

namespace App\Listeners;

use App\Services\StripeSincronizador;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Cashier recibe y verifica los webhooks en /stripe/webhook;
 * aquí actualizamos nuestras suscripciones y pagos.
 */
class ProcesarWebhookStripe
{
    public function __construct(private StripeSincronizador $sincronizador) {}

    public function handle(WebhookReceived $event): void
    {
        $objeto = $event->payload['data']['object'] ?? [];

        match ($event->payload['type'] ?? null) {
            'invoice.paid' => $this->sincronizador->facturaPagada($objeto),
            'invoice.payment_failed' => $this->sincronizador->facturaFallida($objeto),
            'customer.subscription.updated' => $this->sincronizador->suscripcionActualizada($objeto),
            'customer.subscription.deleted' => $this->sincronizador->suscripcionEliminada($objeto),
            default => null,
        };
    }
}
