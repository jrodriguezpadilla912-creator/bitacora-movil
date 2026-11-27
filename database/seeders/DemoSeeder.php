<?php

namespace Database\Seeders;

use App\Enums\EstadoCita;
use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\DisponibilidadService;
use App\Services\MembresiaService;
use App\Services\PuntosService;
use Illuminate\Database\Seeder;

/**
 * Negocio de demostración para la presentación del proyecto.
 *
 * Uso:   php artisan db:seed --class=DemoSeeder
 * Entrar: /negocio/login  con  demo@eltrailero.test  /  Demo12345!
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);

        $negocio = Negocio::updateOrCreate(['slug' => 'el-trailero'], [
            'nombre_negocio' => 'Refaccionaria El Trailero',
            'descripcion' => 'Refacciones y taller para tractocamiones. Frenos, clutch, suspensión y diagnóstico diésel.',
            'color_primario' => '#DC2626',
            'color_secundario' => '#111827',
            'contacto_nombre' => 'Roberto Salinas',
            'email' => 'contacto@eltrailero.test',
            'telefono' => '8112345678',
            'direccion' => 'Carretera a Laredo km 12',
            'ciudad' => 'Monterrey',
            'estado' => 'Nuevo León',
            'activo' => true,
        ]);

        User::updateOrCreate(['email' => 'demo@eltrailero.test'], [
            'name' => 'Roberto Salinas',
            'password' => 'Demo12345!',
            'negocio_id' => $negocio->id,
        ]);

        $plan = Plan::where('slug', 'empresarial')->firstOrFail();
        $periodo = Periodo::where('meses', 12)->firstOrFail();

        $negocio->suscripciones()->updateOrCreate(['notas' => 'Suscripción de demostración'], [
            'plan_id' => $plan->id,
            'periodo_id' => $periodo->id,
            'precio' => $plan->precioPara($periodo)?->precio ?? 0,
            'estado' => EstadoSuscripcion::Activa,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addYear()->subDay(),
            'renovacion_automatica' => false,
        ]);

        $servicios = collect([
            ['nombre' => 'Cambio de balatas (por eje)', 'duracion_minutos' => 90, 'precio' => 850, 'descripcion' => 'Incluye revisión de tambores y ajuste.'],
            ['nombre' => 'Diagnóstico electrónico', 'duracion_minutos' => 60, 'precio' => 650, 'descripcion' => 'Escaneo de códigos con equipo Cummins, Detroit y Paccar.'],
            ['nombre' => 'Cambio de clutch', 'duracion_minutos' => 480, 'precio' => 4500, 'descripcion' => 'Mano de obra, unidad completa.'],
            ['nombre' => 'Revisión de suspensión', 'duracion_minutos' => 60, 'precio' => 450, 'descripcion' => 'Muelles, bolsas de aire y amortiguadores.'],
            ['nombre' => 'Instalación de refacción comprada aquí', 'duracion_minutos' => 120, 'precio' => 0, 'descripcion' => 'Se cotiza en el taller según la pieza.'],
        ])->map(fn (array $s, int $i) => $negocio->servicios()->updateOrCreate(['nombre' => $s['nombre']], $s + ['orden' => $i]));

        $mecanicos = [
            ['nombre' => 'Juan Carlos Pérez', 'puesto' => 'Jefe de taller', 'servicios' => [0, 1, 2, 3, 4]],
            ['nombre' => 'Miguel Ángel Torres', 'puesto' => 'Mecánico', 'servicios' => [0, 2, 3, 4]],
            ['nombre' => 'Luis Hernández', 'puesto' => 'Eléctrico', 'servicios' => [1]],
        ];

        foreach ($mecanicos as $m) {
            $empleado = $negocio->empleados()->updateOrCreate(['nombre' => $m['nombre']], [
                'puesto' => $m['puesto'],
                'activo' => true,
            ]);
            $empleado->servicios()->sync($servicios->only($m['servicios'])->pluck('id'));
        }

        $this->membresiasYClientes($negocio);
        $this->citas($negocio);
    }

    /** Visitas pasadas y citas de los próximos días hábiles (solo la primera vez). */
    private function citas(Negocio $negocio): void
    {
        if ($negocio->citas()->exists()) {
            return;
        }

        $clientes = $negocio->clientes()->orderBy('id')->get();
        $servicios = $negocio->servicios()->orderBy('orden')->get();

        // Visitas pasadas (historial). Sus puntos ya están en la bitácora de puntos de la demo.
        foreach ([[0, 0, 20], [0, 3, 9], [1, 1, 15], [1, 0, 5], [2, 3, 30]] as [$c, $s, $hace]) {
            $inicio = today()->subDays($hace)->setTime(10, 0);
            $negocio->citas()->create([
                'cliente_id' => $clientes[$c]->id,
                'servicio_id' => $servicios[$s]->id,
                'empleado_id' => $servicios[$s]->empleados()->value('empleados.id'),
                'inicio' => $inicio,
                'fin' => $inicio->copy()->addMinutes($servicios[$s]->duracion_minutos),
                'estado' => EstadoCita::Terminada,
                'precio' => $servicios[$s]->precio,
                'confirmada_en' => $inicio->copy()->subDay(),
                'terminada_en' => $inicio->copy()->addMinutes($servicios[$s]->duracion_minutos),
                'notas_taller' => 'Servicio realizado sin novedad.',
            ]);
        }

        // Próximas citas en los siguientes días que el taller abre.
        $agenda = app(AgendaService::class);
        $disponibilidad = app(DisponibilidadService::class);
        $planeadas = [[0, 1, 'panel', null], [1, 0, 'panel', null], [2, 3, 'app', 'Truena la suspensión delantera al frenar']];
        $dia = today()->addDay();

        foreach ($planeadas as $i => [$c, $s, $origen, $notas]) {
            for ($intentos = 0; $intentos < 7; $intentos++, $dia->addDay()) {
                $libre = $disponibilidad->horarios($servicios[$s], $dia)->get($i * 2);

                if ($libre) {
                    $agenda->agendar($clientes[$c], $servicios[$s], $libre['inicio'], origen: $origen, notasCliente: $notas);
                    break;
                }
            }
        }
    }

    private function membresiasYClientes(Negocio $negocio): void
    {
        $planes = collect([
            ['nombre' => 'Transportista', 'precio' => 299, 'duracion_meses' => 1, 'descuento_refacciones' => 10, 'descuento_servicios' => 5,
                'multiplicador_puntos' => '1.0', 'color' => '#2563EB', 'orden' => 1,
                'descripcion' => 'Para el operador independiente que viene seguido.',
                'beneficios' => ['Revisión de frenos sin costo cada mes']],
            ['nombre' => 'Flotilla', 'precio' => 2999, 'duracion_meses' => 12, 'descuento_refacciones' => 15, 'descuento_servicios' => 15,
                'multiplicador_puntos' => '2.0', 'color' => '#DC2626', 'orden' => 2,
                'descripcion' => 'Para empresas con varias unidades.',
                'beneficios' => ['Atención prioritaria en taller', '1 diagnóstico electrónico gratis al mes', 'Crédito a 15 días']],
        ])->mapWithKeys(fn (array $p) => [$p['nombre'] => $negocio->planesMembresia()->updateOrCreate(['nombre' => $p['nombre']], $p)]);

        $clientes = [
            ['nombre' => 'Pedro Ramírez', 'email' => 'pedro@demo.test', 'empresa' => null, 'unidad' => 'Kenworth T680 2019', 'plan' => 'Transportista', 'puntos' => [30, 10]],
            ['nombre' => 'Transportes García (Ana García)', 'email' => 'ana@transportesgarcia.test', 'empresa' => 'Transportes García', 'unidad' => '6 unidades Freightliner', 'plan' => 'Flotilla', 'puntos' => [20, 20, 20]],
            ['nombre' => 'José Luis Martínez', 'email' => 'joseluis@demo.test', 'empresa' => null, 'unidad' => 'International LT 2016', 'plan' => null, 'puntos' => [10]],
        ];

        $membresias = app(MembresiaService::class);
        $puntos = app(PuntosService::class);

        foreach ($clientes as $c) {
            $cliente = $negocio->clientes()->updateOrCreate(['email' => $c['email']], [
                'nombre' => $c['nombre'],
                'empresa' => $c['empresa'],
                'unidad' => $c['unidad'],
                'telefono' => '81'.random_int(10000000, 99999999),
                'activo' => true,
            ]);

            if ($c['plan'] && ! $cliente->membresiaActiva()->exists()) {
                $membresias->asignar($cliente, $planes[$c['plan']], MetodoPago::Efectivo);
            }

            if (! $cliente->movimientosPuntos()->exists()) {
                foreach ($c['puntos'] as $p) {
                    $puntos->sumar($cliente, $p, 'Visita al taller');
                }
            }
        }
    }
}
