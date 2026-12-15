<x-filament-panels::page>
    @php($columnas = $this->columnas)

    @if ($columnas->isEmpty())
        <x-filament::section>
            <x-slot name="heading">Aún no tienes mecánicos</x-slot>
            <x-slot name="description">Da de alta a tu personal en "Mecánicos" para que aparezca su agenda aquí.</x-slot>
        </x-filament::section>
    @else
        <div class="flex gap-4 overflow-x-auto pb-2">
            @foreach ($columnas as $columna)
                <section class="flex w-72 shrink-0 flex-col rounded-xl bg-gray-50 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <header class="mb-3 flex items-baseline justify-between gap-2 px-1">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $columna['titulo'] }}</h3>
                            @if ($columna['subtitulo'])
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $columna['subtitulo'] }}</p>
                            @endif
                        </div>
                        <x-filament::badge color="gray">{{ $columna['citas']->count() }}</x-filament::badge>
                    </header>

                    <div class="flex flex-col gap-2">
                        @forelse ($columna['citas'] as $cita)
                            <a href="{{ $this->urlCita($cita) }}"
                               wire:key="cita-{{ $cita->id }}"
                               class="block rounded-lg bg-white p-3 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500 dark:bg-gray-900 dark:ring-white/10">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold tabular-nums text-gray-950 dark:text-white">
                                        {{ $cita->inicio->format('H:i') }}–{{ $cita->fin->format('H:i') }}
                                    </span>
                                    <x-filament::badge :color="$cita->estado->getColor()" size="sm">
                                        {{ $cita->estado->getLabel() }}
                                    </x-filament::badge>
                                </div>
                                <p class="mt-1 text-sm text-gray-700 dark:text-gray-200">{{ $cita->servicio->nombre }}</p>
                                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $cita->cliente->nombre }}@if ($cita->cliente->unidad) · {{ $cita->cliente->unidad }}@endif
                                </p>
                                @if ($cita->refacciones->isNotEmpty())
                                    @php($sobrePedido = $cita->refacciones->where('estado', \App\Enums\EstadoPieza::SobrePedido)->count())
                                    <p @class([
                                        'mt-1.5 flex items-center gap-1 text-xs',
                                        'text-danger-600 dark:text-danger-400' => $sobrePedido,
                                        'text-gray-500 dark:text-gray-400' => ! $sobrePedido,
                                    ])>
                                        <x-filament::icon icon="heroicon-o-cube" class="h-3.5 w-3.5" />
                                        {{ $cita->refacciones->count() }} {{ $cita->refacciones->count() === 1 ? 'refacción' : 'refacciones' }}{{ $sobrePedido ? " · {$sobrePedido} sobre pedido" : '' }}
                                    </p>
                                @endif
                            </a>
                        @empty
                            <p class="px-1 py-6 text-center text-xs text-gray-400 dark:text-gray-500">Sin citas este día</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
