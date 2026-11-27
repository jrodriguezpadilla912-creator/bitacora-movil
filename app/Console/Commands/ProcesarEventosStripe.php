<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Http\Controllers\WebhookController;

/**
 * SOLO PARA DESARROLLO LOCAL: Stripe no puede enviar webhooks a tu computadora,
 * así que este comando consulta los eventos recientes en la API de Stripe y los
 * procesa igual que si hubieran llegado a /stripe/webhook.
 * En producción no se usa: Stripe envía los webhooks directo al servidor.
 */
#[Signature('stripe:procesar-eventos {--minutos=60 : Revisar eventos de los últimos N minutos} {--todos : Reprocesar aunque ya se hayan procesado}')]
#[Description('(Desarrollo) Trae eventos de Stripe por API y los procesa como webhooks')]
class ProcesarEventosStripe extends Command
{
    private const TIPOS = [
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'customer.updated',
        'invoice.paid',
        'invoice.payment_failed',
        'invoice.payment_action_required',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Este comando es solo para desarrollo.');

            return self::FAILURE;
        }

        $eventos = Cashier::stripe()->events->all([
            'types' => self::TIPOS,
            'created' => ['gte' => now()->subMinutes((int) $this->option('minutos'))->timestamp],
            'limit' => 100,
        ]);

        // Stripe los devuelve del más nuevo al más viejo; se procesan en orden cronológico.
        $lista = collect($eventos->autoPagingIterator())->sortBy('created')->values();
        $procesados = 0;

        foreach ($lista as $evento) {
            $clave = "stripe-evento:{$evento->id}";

            if (! $this->option('todos') && Cache::has($clave)) {
                continue;
            }

            $request = Request::create('/stripe/webhook', 'POST', [], [], [], [], json_encode($evento->toArray()));
            app(WebhookController::class)->handleWebhook($request);

            Cache::put($clave, true, now()->addDays(3));
            $this->line("  {$evento->type}  {$evento->id}");
            $procesados++;
        }

        $this->info("Eventos procesados: {$procesados}");

        return self::SUCCESS;
    }
}
