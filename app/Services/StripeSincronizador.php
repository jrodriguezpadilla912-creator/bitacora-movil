<?php

namespace App\Services;

use App\Enums\EstadoPago;
use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Models\Negocio;
use App\Models\Pago;
use App\Models\PlanPrecio;
use App\Models\Suscripcion;
use App\Notifications\PagoRechazado;
use App\Notifications\RenovacionConfirmada;
use App\Notifications\SuscripcionActivada;
use App\Notifications\SuscripcionTerminada;
use App\Support\Correo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Traduce los eventos de Stripe a nuestras suscripciones y pagos.
 * Es idempotente: procesar dos veces el mismo evento no duplica nada.
 */
class StripeSincronizador
{
    /** Stripe cobró una factura de suscripción (alta o renovación). */
    public function facturaPagada(array $factura): ?Suscripcion
    {
        $stripeSubId = $this->suscripcionDeFactura($factura);
        $negocio = Negocio::where('stripe_id', $factura['customer'] ?? null)->first();
        $linea = $this->lineaPrincipal($factura);
        $precio = PlanPrecio::with('periodo')->where('stripe_price_id', $this->precioDeLinea($linea))->first();

        if (! $stripeSubId || ! $negocio || ! $precio) {
            Log::warning('Stripe invoice.paid ignorada: no coincide con negocio/precio', [
                'invoice' => $factura['id'] ?? null,
                'subscription' => $stripeSubId,
                'customer' => $factura['customer'] ?? null,
            ]);

            return null;
        }

        [$suscripcion, $pago, $eraActiva] = DB::transaction(function () use ($factura, $stripeSubId, $negocio, $linea, $precio) {
            $inicio = Carbon::createFromTimestamp($linea['period']['start'], config('app.timezone'))->startOfDay();
            $fin = Carbon::createFromTimestamp($linea['period']['end'], config('app.timezone'))->startOfDay();

            $suscripcion = Suscripcion::firstOrNew(['stripe_subscription_id' => $stripeSubId]);
            $eraActiva = $suscripcion->exists && $suscripcion->estado === EstadoSuscripcion::Activa;
            $suscripcion->fill([
                'negocio_id' => $negocio->id,
                'plan_id' => $precio->plan_id,
                'periodo_id' => $precio->periodo_id,
                'precio' => $precio->precio,
                'moneda' => $precio->moneda,
                'estado' => EstadoSuscripcion::Activa,
                'fecha_inicio' => $suscripcion->fecha_inicio ?? $inicio,
                'fecha_fin' => $fin,
                'renovacion_automatica' => true,
            ])->save();

            $pago = Pago::updateOrCreate(
                ['stripe_invoice_id' => $factura['id']],
                [
                    'suscripcion_id' => $suscripcion->id,
                    'monto' => ($factura['amount_paid'] ?? 0) / 100,
                    'moneda' => strtoupper($factura['currency'] ?? 'mxn'),
                    'metodo' => MetodoPago::Linea,
                    'estado' => EstadoPago::Pagado,
                    'referencia' => $factura['number'] ?? null,
                    'pagado_en' => Carbon::createFromTimestamp(
                        Arr::get($factura, 'status_transitions.paid_at') ?? now()->timestamp,
                        config('app.timezone'),
                    ),
                ],
            );

            return [$suscripcion, $pago, $eraActiva];
        });

        // Correos fuera de la transacción y solo la primera vez que llega esta factura.
        if ($pago->wasRecentlyCreated || $pago->wasChanged('estado')) {
            $suscripcion->load(['plan', 'periodo']);
            Correo::enviar($negocio, $eraActiva
                ? new RenovacionConfirmada($suscripcion, $pago)
                : new SuscripcionActivada($suscripcion));
        }

        return $suscripcion;
    }

    /** Falló el cobro (tarjeta rechazada, sin fondos...). Stripe reintentará solo. */
    public function facturaFallida(array $factura): void
    {
        $suscripcion = Suscripcion::with('negocio')->where('stripe_subscription_id', $this->suscripcionDeFactura($factura))->first();

        if (! $suscripcion) {
            return;
        }

        $pago = Pago::updateOrCreate(
            ['stripe_invoice_id' => $factura['id']],
            [
                'suscripcion_id' => $suscripcion->id,
                'monto' => ($factura['amount_due'] ?? 0) / 100,
                'moneda' => strtoupper($factura['currency'] ?? 'mxn'),
                'metodo' => MetodoPago::Linea,
                'estado' => EstadoPago::Rechazado,
                'referencia' => $factura['number'] ?? null,
            ],
        );

        // Stripe reintenta varias veces la misma factura: se avisa solo en el primer rechazo.
        if ($pago->wasRecentlyCreated) {
            Correo::enviar($suscripcion->negocio, new PagoRechazado($suscripcion));

            if ($admin = config('gestor.correo_admin')) {
                Correo::enviar(Notification::route('mail', $admin), new PagoRechazado($suscripcion));
            }
        }
    }

    /** Cambió la suscripción en Stripe (cancelación programada, cambio de plan, impago...). */
    public function suscripcionActualizada(array $sub): void
    {
        $suscripcion = Suscripcion::where('stripe_subscription_id', $sub['id'])->first();

        if (! $suscripcion) {
            return;
        }

        $cambios = ['renovacion_automatica' => ! ($sub['cancel_at_period_end'] ?? false) && empty($sub['cancel_at'])];

        if (in_array($sub['status'] ?? null, ['unpaid', 'incomplete_expired'], true)) {
            $cambios['estado'] = EstadoSuscripcion::Suspendida;
        }

        $suscripcion->update($cambios);
    }

    /** La suscripción terminó en Stripe: el negocio pierde el acceso. */
    public function suscripcionEliminada(array $sub): void
    {
        $suscripcion = Suscripcion::with('negocio')
            ->where('stripe_subscription_id', $sub['id'])
            ->where('estado', '!=', EstadoSuscripcion::Cancelada)
            ->first();

        if (! $suscripcion) {
            return;
        }

        $suscripcion->update([
            'estado' => EstadoSuscripcion::Cancelada,
            'cancelada_en' => now(),
            'renovacion_automatica' => false,
        ]);

        Correo::enviar($suscripcion->negocio, new SuscripcionTerminada($suscripcion, cancelada: true));
    }

    private function suscripcionDeFactura(array $factura): ?string
    {
        // API nueva (2025+): invoice.parent.subscription_details.subscription; API anterior: invoice.subscription
        return Arr::get($factura, 'parent.subscription_details.subscription') ?? ($factura['subscription'] ?? null);
    }

    private function lineaPrincipal(array $factura): array
    {
        $lineas = Arr::get($factura, 'lines.data', []);

        // La línea del periodo actual es la que no es prorrateo.
        return collect($lineas)->first(fn ($l) => ! ($l['proration'] ?? Arr::get($l, 'parent.subscription_item_details.proration', false)))
            ?? ($lineas[0] ?? []);
    }

    private function precioDeLinea(array $linea): ?string
    {
        return Arr::get($linea, 'pricing.price_details.price') ?? Arr::get($linea, 'price.id');
    }
}
