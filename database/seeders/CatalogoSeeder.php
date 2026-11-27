<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Periodo;
use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de periodos, módulos y planes.
 * Los precios y límites son PROVISIONALES: ajústalos con los valores reales.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $periodos = collect([
            ['nombre' => '1 mes', 'meses' => 1],
            ['nombre' => '6 meses', 'meses' => 6],
            ['nombre' => '1 año', 'meses' => 12],
        ])->mapWithKeys(fn ($p) => [$p['meses'] => Periodo::updateOrCreate(['meses' => $p['meses']], $p)]);

        // Funciones de la plataforma que cada plan habilita para la refaccionaria.
        $modulos = collect([
            ['clave' => 'agenda', 'nombre' => 'Agenda de taller y citas en línea'],
            ['clave' => 'personal', 'nombre' => 'Gestión de mecánicos y personal'],
            ['clave' => 'app_marca', 'nombre' => 'App móvil con tu logo y colores'],
            ['clave' => 'membresias', 'nombre' => 'Membresías para transportistas'],
            ['clave' => 'puntos', 'nombre' => 'Puntos y beneficios por visita'],
            ['clave' => 'recordatorios', 'nombre' => 'Recordatorios automáticos de citas'],
            ['clave' => 'promociones', 'nombre' => 'Promociones por notificación push'],
            ['clave' => 'reportes', 'nombre' => 'Reportes de citas y membresías'],
        ])->mapWithKeys(fn ($m) => [$m['clave'] => Modulo::updateOrCreate(['clave' => $m['clave']], $m)]);

        // Planes que la refaccionaria paga a la plataforma.
        $planes = [
            [
                'datos' => ['nombre' => 'Básico', 'slug' => 'basico', 'orden' => 1,
                    'descripcion' => 'Para refaccionarias que empiezan a dar servicio de taller.',
                    'max_empleados' => 3, 'max_clientes' => 200, 'max_servicios' => 10],
                'modulos' => ['agenda', 'personal', 'app_marca', 'membresias'],
                'precios' => [1 => 499, 6 => 2699, 12 => 4999],
            ],
            [
                'datos' => ['nombre' => 'Profesional', 'slug' => 'profesional', 'orden' => 2,
                    'descripcion' => 'Para talleres con clientela frecuente y flotillas.',
                    'max_empleados' => 10, 'max_clientes' => 1000, 'max_servicios' => 40],
                'modulos' => ['agenda', 'personal', 'app_marca', 'membresias', 'puntos', 'recordatorios'],
                'precios' => [1 => 899, 6 => 4899, 12 => 8999],
            ],
            [
                'datos' => ['nombre' => 'Empresarial', 'slug' => 'empresarial', 'orden' => 3,
                    'descripcion' => 'Todas las funciones, sin límites.',
                    'max_empleados' => null, 'max_clientes' => null, 'max_servicios' => null],
                'modulos' => $modulos->keys()->all(),
                'precios' => [1 => 1499, 6 => 7999, 12 => 14999],
            ],
        ];

        foreach ($planes as $p) {
            $plan = Plan::updateOrCreate(['slug' => $p['datos']['slug']], $p['datos']);
            $plan->modulos()->sync($modulos->only($p['modulos'])->pluck('id'));

            foreach ($p['precios'] as $meses => $precio) {
                $plan->precios()->updateOrCreate(
                    ['periodo_id' => $periodos[$meses]->id],
                    ['precio' => $precio, 'moneda' => 'MXN'],
                );
            }
        }
    }
}
