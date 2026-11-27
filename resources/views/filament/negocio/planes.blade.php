<x-filament-panels::page>
    <div class="flex flex-wrap gap-2">
        @foreach ($this->periodos as $periodo)
            <x-filament::button
                wire:click="$set('meses', {{ $periodo->meses }})"
                :color="$meses === $periodo->meses ? 'primary' : 'gray'"
                size="sm">
                {{ $periodo->nombre }}
            </x-filament::button>
        @endforeach
    </div>

    <div class="grid gap-6 md:grid-cols-3">
        @foreach ($this->planes as $plan)
            @php($precio = $plan->precios->first(fn ($p) => $p->periodo->meses === $meses))
            @php($mensual = $plan->precios->first(fn ($p) => $p->periodo->meses === 1))
            @php($esActual = $precio && $precio->stripe_price_id && $precio->stripe_price_id === $this->precioActualStripe)

            <x-filament::section>
                <x-slot name="heading">{{ $plan->nombre }}</x-slot>
                <x-slot name="description">{{ $plan->descripcion }}</x-slot>

                @if ($precio)
                    <p class="text-3xl font-bold">
                        ${{ number_format($precio->precio, 0) }}
                        <span class="text-base font-normal text-gray-500 dark:text-gray-400">{{ $precio->moneda }} / {{ $precio->periodo->nombre }}</span>
                    </p>
                    @if ($mensual && $meses > 1)
                        @php($ahorro = $mensual->precio * $meses - $precio->precio)
                        @if ($ahorro > 0)
                            <p class="mt-1 text-sm text-success-600 dark:text-success-400">Ahorras ${{ number_format($ahorro, 0) }} vs. pago mensual</p>
                        @endif
                    @endif
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">No disponible en este periodo.</p>
                @endif

                <ul class="mt-4 space-y-1 text-sm">
                    <li>{{ $plan->max_empleados ? "Hasta {$plan->max_empleados} empleados" : 'Empleados ilimitados' }}</li>
                    <li>{{ $plan->max_clientes ? 'Hasta '.number_format($plan->max_clientes).' clientes en la app' : 'Clientes ilimitados' }}</li>
                    <li>{{ $plan->max_servicios ? "Hasta {$plan->max_servicios} servicios" : 'Servicios ilimitados' }}</li>
                    @foreach ($plan->modulos as $modulo)
                        <li class="flex items-center gap-1">
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4 text-success-600" /> {{ $modulo->nombre }}
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">
                    @if ($esActual)
                        <x-filament::button color="gray" disabled class="w-full">Tu plan actual</x-filament::button>
                    @elseif ($precio && $this->precioActualStripe)
                        <x-filament::button
                            class="w-full"
                            wire:click="contratar({{ $precio->id }})"
                            wire:loading.attr="disabled"
                            wire:confirm="¿Cambiar a este plan? Hoy se cobrará o abonará la diferencia proporcional.">
                            Cambiar a este plan
                        </x-filament::button>
                    @elseif ($precio)
                        <x-filament::button
                            class="w-full"
                            wire:click="contratar({{ $precio->id }})"
                            wire:loading.attr="disabled">
                            Contratar
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        Pago seguro con tarjeta a través de Stripe. La renovación es automática y puedes cancelarla cuando quieras.
    </p>
</x-filament-panels::page>
