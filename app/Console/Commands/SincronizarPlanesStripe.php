<?php

namespace App\Console\Commands;

use App\Models\Plan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Cashier\Cashier;

/**
 * Crea en Stripe un producto por plan y un precio recurrente por cada periodo.
 * Ejecútalo cada vez que agregues un plan o cambies un precio.
 * Los precios en Stripe no se pueden editar: si cambia el monto se crea uno nuevo
 * y el anterior se archiva (los negocios actuales conservan su precio hasta que cambien de plan).
 */
#[Signature('stripe:sincronizar-planes')]
#[Description('Publica los planes y precios del gestor en Stripe')]
class SincronizarPlanesStripe extends Command
{
    public function handle(): int
    {
        if (! config('cashier.secret')) {
            $this->error('Falta STRIPE_SECRET en el archivo .env');

            return self::FAILURE;
        }

        $stripe = Cashier::stripe();

        // Productos que ya existen en Stripe (por si la base local se reinició y perdió los IDs).
        $productosStripe = collect($stripe->products->all(['limit' => 100])->autoPagingIterator())
            ->keyBy(fn ($p) => $p->metadata['plan_slug'] ?? $p->id);

        foreach (Plan::with('precios.periodo')->get() as $plan) {
            $datosProducto = [
                'name' => config('app.name')." · {$plan->nombre}",
                'description' => $plan->descripcion ?: null,
                'active' => $plan->activo,
                'metadata' => ['plan_slug' => $plan->slug],
            ];

            $productoId = $plan->stripe_product_id ?? $productosStripe->get($plan->slug)?->id;

            if ($productoId) {
                $stripe->products->update($productoId, $datosProducto);
                $plan->update(['stripe_product_id' => $productoId]);
            } else {
                $plan->update(['stripe_product_id' => $stripe->products->create($datosProducto)->id]);
            }

            foreach ($plan->precios as $precio) {
                $centavos = (int) round($precio->precio * 100);
                $moneda = strtolower($precio->moneda);
                $meses = $precio->periodo->meses;
                $lookupKey = "{$plan->slug}_{$meses}m";

                $coincide = fn ($p) => $p
                    && $p->unit_amount === $centavos
                    && $p->currency === $moneda
                    && $p->recurring?->interval_count === $meses;

                // 1) El que tenemos guardado, 2) el que tiene nuestra lookup_key, 3) uno idéntico ya creado antes.
                $actual = $precio->stripe_price_id ? $stripe->prices->retrieve($precio->stripe_price_id) : null;
                $actual ??= $stripe->prices->all(['lookup_keys' => [$lookupKey], 'limit' => 1])->data[0] ?? null;
                $actual ??= collect($stripe->prices->all(['product' => $plan->stripe_product_id, 'active' => true, 'limit' => 100])->data)
                    ->first($coincide);

                $vigente = $coincide($actual);

                if ($vigente && $actual->lookup_key !== $lookupKey) {
                    $stripe->prices->update($actual->id, ['lookup_key' => $lookupKey, 'transfer_lookup_key' => true]);
                }

                if ($vigente && $precio->stripe_price_id !== $actual->id) {
                    $precio->update(['stripe_price_id' => $actual->id]);
                }

                if (! $vigente) {
                    $nuevo = $stripe->prices->create([
                        'product' => $plan->stripe_product_id,
                        'unit_amount' => $centavos,
                        'currency' => $moneda,
                        'recurring' => ['interval' => 'month', 'interval_count' => $meses],
                        'nickname' => "{$plan->nombre} · {$precio->periodo->nombre}",
                        'lookup_key' => $lookupKey,
                        'transfer_lookup_key' => true,
                        'metadata' => ['plan_slug' => $plan->slug, 'meses' => $meses],
                    ]);

                    if ($actual) {
                        $stripe->prices->update($actual->id, ['active' => false]);
                    }

                    $precio->update(['stripe_price_id' => $nuevo->id]);
                }

                if ($actual && $vigente && $actual->active !== $precio->activo) {
                    $stripe->prices->update($actual->id, ['active' => $precio->activo]);
                }

                $this->line(sprintf('  %-12s %-8s $%s  %s', $plan->nombre, $precio->periodo->nombre, number_format($precio->precio, 2), $vigente ? 'sin cambios' : 'publicado'));
            }
        }

        $this->info('Planes sincronizados con Stripe.');

        return self::SUCCESS;
    }
}
