<x-filament-panels::page>
    @php($s = $this->suscripcion)

    @if ($s?->enGracia())
        <div class="rounded-xl border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-500/40 dark:bg-danger-500/10 dark:text-danger-300">
            <strong>No pudimos cobrar tu renovación.</strong>
            Tu panel y la app de tus clientes seguirán funcionando hasta el <strong>{{ $s->fechaLimite()->format('d/m/Y') }}</strong>.
            Actualiza tu método de pago con el botón <em>Métodos de pago y facturas</em> para evitar que se detenga.
        </div>
    @endif

    @if ($s)
        <x-filament::section>
            <x-slot name="heading">Plan {{ $s->plan->nombre }} · {{ $s->periodo->nombre }}</x-slot>
            <x-slot name="description">
                Vigente del {{ $s->fecha_inicio->format('d/m/Y') }} al {{ $s->fecha_fin->format('d/m/Y') }}
                ({{ $s->diasRestantes() }} días restantes).
                {{ $s->renovacion_automatica ? 'Se renueva automáticamente.' : 'No se renovará automáticamente.' }}
            </x-slot>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Límites</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li>Empleados / mecánicos: <strong>{{ $s->plan->max_empleados ?? 'Ilimitados' }}</strong></li>
                        <li>Clientes en la app: <strong>{{ $s->plan->max_clientes ? number_format($s->plan->max_clientes) : 'Ilimitados' }}</strong></li>
                        <li>Servicios en catálogo: <strong>{{ $s->plan->max_servicios ?? 'Ilimitados' }}</strong></li>
                    </ul>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Módulos incluidos</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($s->plan->modulos as $modulo)
                            <x-filament::badge color="success">{{ $modulo->nombre }}</x-filament::badge>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                @if ($this->ultima)
                    Tu suscripción {{ strtolower($this->ultima->estado->getLabel()) }}
                @else
                    Aún no tienes una suscripción
                @endif
            </x-slot>
            <x-slot name="description">
                Contrata un plan para activar tu agenda en línea y la app para tus clientes. Se activa en cuanto se confirma el pago.
            </x-slot>
            <x-filament::button tag="a" :href="\App\Filament\Negocio\Pages\Planes::getUrl()" icon="heroicon-o-squares-2x2">
                Ver planes
            </x-filament::button>
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Código de tu negocio</x-slot>
        <x-slot name="description">Tus clientes lo escriben en la app para entrar a tu refaccionaria.</x-slot>
        <div class="flex flex-wrap items-center gap-3"
             x-data="{ copiado: false }">
            <code class="rounded-lg bg-gray-100 px-4 py-2 font-mono text-lg tracking-wider dark:bg-white/5">{{ $this->negocio->slug }}</code>
            <x-filament::button color="gray" size="sm" icon="heroicon-o-clipboard"
                x-on:click="navigator.clipboard.writeText('{{ $this->negocio->slug }}'); copiado = true; setTimeout(() => copiado = false, 2000)">
                <span x-text="copiado ? 'Copiada' : 'Copiar'">Copiar</span>
            </x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Pagos</x-slot>
        @if ($this->pagos->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay pagos.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pe-4 font-medium">Fecha</th>
                            <th class="py-2 pe-4 font-medium">Folio</th>
                            <th class="py-2 pe-4 font-medium">Monto</th>
                            <th class="py-2 font-medium">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($this->pagos as $pago)
                            <tr>
                                <td class="py-2 pe-4">{{ ($pago->pagado_en ?? $pago->created_at)->format('d/m/Y') }}</td>
                                <td class="py-2 pe-4">{{ $pago->referencia ?? '—' }}</td>
                                <td class="py-2 pe-4">${{ number_format($pago->monto, 2) }} {{ $pago->moneda }}</td>
                                <td class="py-2"><x-filament::badge :color="$pago->estado->getColor()">{{ $pago->estado->getLabel() }}</x-filament::badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
