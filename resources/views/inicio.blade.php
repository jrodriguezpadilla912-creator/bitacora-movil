<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · Planes</title>
    <meta name="description" content="Agenda de taller, membresías para transportistas y app móvil con la marca de tu refaccionaria.">
    <script>
        // Mismo tema que los paneles: Filament lo guarda en esta clave (light | dark | system).
        (() => {
            const CLAVE = 'filament:theme:mode';
            const oscuroDelSistema = window.matchMedia('(prefers-color-scheme: dark)');

            const leer = () => {
                try { return localStorage.getItem(CLAVE) || 'system'; } catch { return 'system'; }
            };

            window.aplicarTema = (tema = leer()) => {
                const oscuro = tema === 'dark' || (tema === 'system' && oscuroDelSistema.matches);
                document.documentElement.classList.toggle('dark', oscuro);
                document.documentElement.style.colorScheme = oscuro ? 'dark' : 'light';
                document.querySelectorAll('[data-tema]').forEach((boton) => {
                    boton.setAttribute('aria-pressed', String(boton.dataset.tema === tema));
                });
            };

            window.elegirTema = (tema) => {
                try { localStorage.setItem(CLAVE, tema); } catch {}
                window.aplicarTema(tema);
            };

            aplicarTema();
            oscuroDelSistema.addEventListener('change', () => aplicarTema());
            window.addEventListener('storage', (e) => e.key === CLAVE && aplicarTema());
            document.addEventListener('DOMContentLoaded', () => aplicarTema());
        })();
    </script>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-stone-50 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
        <a href="{{ route('inicio') }}" class="font-semibold tracking-tight">{{ config('app.name') }}</a>
        <nav class="flex items-center gap-3 text-sm">
            <div role="group" aria-label="Tema de la página"
                 class="flex items-center rounded-lg border border-stone-200 bg-white p-0.5 dark:border-stone-800 dark:bg-stone-900">
                @foreach (['light' => ['Claro', 'M12 3v1.5M12 19.5V21M4.22 4.22l1.06 1.06M18.72 18.72l1.06 1.06M3 12h1.5M19.5 12H21M4.22 19.78l1.06-1.06M18.72 5.28l1.06-1.06M16.5 12a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z'],
                           'dark' => ['Oscuro', 'M21.75 15.002A9.72 9.72 0 0 1 18 15.75 9.75 9.75 0 0 1 8.25 6c0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25 9.75 9.75 0 0 0 12.75 21a9.753 9.753 0 0 0 9-5.998Z'],
                           'system' => ['Sistema', 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25']] as $tema => [$etiqueta, $icono])
                    <button type="button" data-tema="{{ $tema }}" aria-pressed="false" title="Tema {{ strtolower($etiqueta) }}"
                            onclick="elegirTema('{{ $tema }}')"
                            class="rounded-md p-1.5 text-stone-500 hover:text-stone-900 aria-pressed:bg-amber-500 aria-pressed:text-stone-950 dark:text-stone-400 dark:hover:text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}" />
                        </svg>
                        <span class="sr-only">{{ $etiqueta }}</span>
                    </button>
                @endforeach
            </div>
            @auth
                <a href="{{ auth()->user()->es_admin ? '/admin' : '/negocio' }}" class="rounded-lg bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Mi cuenta</a>
            @else
                <a href="/negocio/login" class="px-2 py-2 hover:underline">Iniciar sesión</a>
                <a href="/negocio/register" class="rounded-lg bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Crear cuenta</a>
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 pb-20">
        <section class="py-12 text-center md:py-16">
            <h1 class="text-3xl font-bold tracking-tight text-balance md:text-5xl">Tu refaccionaria de camiones, en el celular de tus clientes</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-stone-600 dark:text-stone-400">
                Agenda de taller en línea, membresías para transportistas y flotillas, puntos por visita y notificaciones. Todo con tu logo y tus colores.
            </p>
        </section>

        <div class="mb-8 flex justify-center">
            <div class="inline-flex rounded-xl border border-stone-200 bg-white p-1 dark:border-stone-800 dark:bg-stone-900">
                @foreach ($periodos as $periodo)
                    <a href="{{ route('inicio', ['meses' => $periodo->meses]) }}#planes"
                       class="rounded-lg px-4 py-2 text-sm font-medium {{ $meses === $periodo->meses ? 'bg-amber-500 text-stone-950' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white' }}">
                        {{ $periodo->nombre }}
                    </a>
                @endforeach
            </div>
        </div>

        <section id="planes" class="grid gap-6 md:grid-cols-3">
            @foreach ($planes as $plan)
                @php($precio = $plan->precios->first(fn ($p) => $p->periodo->meses === $meses))
                @php($mensual = $plan->precios->first(fn ($p) => $p->periodo->meses === 1))
                @php($destacado = $loop->iteration === 2)

                <article class="flex flex-col rounded-2xl border bg-white p-6 dark:bg-stone-900 {{ $destacado ? 'border-amber-500 ring-2 ring-amber-500' : 'border-stone-200 dark:border-stone-800' }}">
                    @if ($destacado)
                        <span class="mb-3 self-start rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">Más elegido</span>
                    @endif
                    <h2 class="text-xl font-semibold">{{ $plan->nombre }}</h2>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">{{ $plan->descripcion }}</p>

                    <div class="mt-6">
                        @if ($precio)
                            <p class="text-4xl font-bold tabular-nums">${{ number_format($precio->precio, 0) }}
                                <span class="text-base font-normal text-stone-500">{{ $precio->moneda }} / {{ $precio->periodo->nombre }}</span>
                            </p>
                            @if ($mensual && $meses > 1 && ($ahorro = $mensual->precio * $meses - $precio->precio) > 0)
                                <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-400">Ahorras ${{ number_format($ahorro, 0) }} vs. pago mensual</p>
                            @endif
                        @else
                            <p class="text-sm text-stone-500">No disponible en este periodo.</p>
                        @endif
                    </div>

                    <ul class="mt-6 flex-1 space-y-2 text-sm">
                        <li>{{ $plan->max_empleados ? "Hasta {$plan->max_empleados} empleados" : 'Empleados ilimitados' }}</li>
                        <li>{{ $plan->max_clientes ? 'Hasta '.number_format($plan->max_clientes).' clientes en la app' : 'Clientes ilimitados' }}</li>
                        <li>{{ $plan->max_servicios ? "Hasta {$plan->max_servicios} servicios" : 'Servicios ilimitados' }}</li>
                        @foreach ($plan->modulos as $modulo)
                            <li class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 flex-none text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                {{ $modulo->nombre }}
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ auth()->user()?->negocio ? '/negocio/'.auth()->user()->negocio->slug.'/planes?meses='.$meses : '/negocio/register' }}"
                       class="mt-8 block rounded-lg px-4 py-3 text-center font-medium {{ $destacado ? 'bg-amber-500 text-stone-950 hover:bg-amber-400' : 'bg-stone-900 text-white hover:bg-stone-700 dark:bg-white dark:text-stone-900 dark:hover:bg-stone-200' }}">
                        Empezar con {{ $plan->nombre }}
                    </a>
                </article>
            @endforeach
        </section>

        <section class="mx-auto mt-16 max-w-3xl">
            <h2 class="text-xl font-semibold">¿Cómo funciona?</h2>
            <ol class="mt-4 space-y-3 text-stone-700 dark:text-stone-300">
                <li><strong>1. Registra tu refaccionaria</strong> y elige tu plan; pagas con tarjeta de forma segura.</li>
                <li><strong>2. Personaliza tu negocio:</strong> logo, colores, servicios de taller, horarios y mecánicos.</li>
                <li><strong>3. Comparte tu código</strong> con tus clientes: entran a la app con tu marca, agendan y consultan su membresía.</li>
                <li><strong>4. Recibe citas y notifica:</strong> confirma, asigna mecánico y envía promociones a sus celulares.</li>
            </ol>
        </section>
    </main>

    <footer class="border-t border-stone-200 py-8 text-center text-sm text-stone-500 dark:border-stone-800">
        © {{ date('Y') }} {{ config('app.name') }}
    </footer>
</body>
</html>
