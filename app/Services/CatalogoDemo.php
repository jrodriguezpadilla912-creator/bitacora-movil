<?php

namespace App\Services;

use App\Models\Negocio;
use App\Models\Refaccion;
use App\Models\Servicio;
use Illuminate\Http\File;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Catálogo de ejemplo de un taller de tractocamiones: servicios, refacciones
 * con su ilustración y el kit de piezas de cada servicio.
 *
 * Solo agrega lo que falta: lo que el negocio ya tiene (mismo nombre de
 * servicio o mismo número de parte) no se toca, así que se puede correr en
 * un negocio real sin perder sus precios ni su existencia.
 */
class CatalogoDemo
{
    /** @var array<string, array{nombre: string, duracion_minutos: int, precio: int, descripcion: string}> */
    public const SERVICIOS = [
        'balatas' => ['nombre' => 'Cambio de balatas (por eje)', 'duracion_minutos' => 90, 'precio' => 850, 'descripcion' => 'Incluye revisión de tambores y ajuste.'],
        'diagnostico' => ['nombre' => 'Diagnóstico electrónico', 'duracion_minutos' => 60, 'precio' => 650, 'descripcion' => 'Escaneo de códigos con equipo Cummins, Detroit y Paccar.'],
        'clutch' => ['nombre' => 'Cambio de clutch', 'duracion_minutos' => 480, 'precio' => 4500, 'descripcion' => 'Mano de obra, unidad completa.'],
        'suspension' => ['nombre' => 'Revisión de suspensión', 'duracion_minutos' => 60, 'precio' => 450, 'descripcion' => 'Muelles, bolsas de aire y amortiguadores.'],
        'instalacion' => ['nombre' => 'Instalación de refacción comprada aquí', 'duracion_minutos' => 120, 'precio' => 0, 'descripcion' => 'Se cotiza en el taller según la pieza.'],
        'afinacion' => ['nombre' => 'Afinación diésel', 'duracion_minutos' => 180, 'precio' => 1200, 'descripcion' => 'Cambio de aceite y filtros de aceite, diésel y aire.'],
        'tambores' => ['nombre' => 'Cambio de tambores y cámaras de freno', 'duracion_minutos' => 240, 'precio' => 1800, 'descripcion' => 'Por eje. Incluye purga y prueba de frenado.'],
        'enfriamiento' => ['nombre' => 'Servicio al sistema de enfriamiento', 'duracion_minutos' => 180, 'precio' => 1500, 'descripcion' => 'Bomba de agua, banda y cambio de anticongelante.'],
        'carga' => ['nombre' => 'Sistema de carga y arranque', 'duracion_minutos' => 150, 'precio' => 1100, 'descripcion' => 'Prueba y cambio de alternador, marcha y baterías.'],
        'luces' => ['nombre' => 'Instalación de faros LED', 'duracion_minutos' => 60, 'precio' => 400, 'descripcion' => 'Faros de trabajo con cableado y relevador.'],
    ];

    /**
     * La clave también es el nombre de la ilustración en database/seeders/fotos-refacciones.
     *
     * @var array<string, array{nombre: string, numero_parte: string, marca: string, categoria: string, precio: int, existencia: int}>
     */
    public const REFACCIONES = [
        'balata' => ['nombre' => 'Balata para tractocamión 4515', 'numero_parte' => 'FR-4515', 'marca' => 'Fras-le', 'categoria' => 'Frenos', 'precio' => 380, 'existencia' => 24],
        'liquido' => ['nombre' => 'Líquido de frenos DOT 4 (1 L)', 'numero_parte' => 'BX-DOT4', 'marca' => 'Bendix', 'categoria' => 'Frenos', 'precio' => 165, 'existencia' => 12],
        'matraca' => ['nombre' => 'Matraca de ajuste automático', 'numero_parte' => 'BX-801', 'marca' => 'Bendix', 'categoria' => 'Frenos', 'precio' => 1450, 'existencia' => 2],
        'disco' => ['nombre' => 'Disco de clutch 15.5"', 'numero_parte' => 'EA-1552', 'marca' => 'Eaton', 'categoria' => 'Clutch', 'precio' => 7800, 'existencia' => 1],
        'collarin' => ['nombre' => 'Collarín de clutch', 'numero_parte' => 'EA-CL20', 'marca' => 'Eaton', 'categoria' => 'Clutch', 'precio' => 1250, 'existencia' => 3],
        'amortiguador' => ['nombre' => 'Amortiguador de cabina', 'numero_parte' => 'MO-6531', 'marca' => 'Monroe', 'categoria' => 'Suspensión', 'precio' => 980, 'existencia' => 8],
        'bolsa' => ['nombre' => 'Bolsa de aire de suspensión', 'numero_parte' => 'FS-9781', 'marca' => 'Firestone', 'categoria' => 'Suspensión', 'precio' => 2350, 'existencia' => 0],
        'filtro_aceite' => ['nombre' => 'Filtro de aceite', 'numero_parte' => 'LF-9009', 'marca' => 'Fleetguard', 'categoria' => 'Filtros', 'precio' => 420, 'existencia' => 30],
        'filtro_diesel' => ['nombre' => 'Filtro de diésel', 'numero_parte' => 'FF-5488', 'marca' => 'Fleetguard', 'categoria' => 'Filtros', 'precio' => 510, 'existencia' => 18],
        'aceite' => ['nombre' => 'Aceite 15W-40 (cubeta 19 L)', 'numero_parte' => 'RO-1540', 'marca' => 'Mobil Delvac', 'categoria' => 'Lubricantes', 'precio' => 2100, 'existencia' => 10],
        'tambor' => ['nombre' => 'Tambor de freno 16.5"', 'numero_parte' => 'WB-3600', 'marca' => 'Webb', 'categoria' => 'Frenos', 'precio' => 2650, 'existencia' => 6],
        'camara' => ['nombre' => 'Cámara de freno 30/30', 'numero_parte' => 'BX-3030', 'marca' => 'Bendix', 'categoria' => 'Frenos', 'precio' => 1380, 'existencia' => 4],
        'filtro_aire' => ['nombre' => 'Filtro de aire', 'numero_parte' => 'AF-25557', 'marca' => 'Fleetguard', 'categoria' => 'Filtros', 'precio' => 890, 'existencia' => 9],
        'bomba_agua' => ['nombre' => 'Bomba de agua', 'numero_parte' => 'CU-4089', 'marca' => 'Cummins', 'categoria' => 'Motor', 'precio' => 4200, 'existencia' => 2],
        'banda' => ['nombre' => 'Banda poly-V 8PK', 'numero_parte' => 'GT-8PK2050', 'marca' => 'Gates', 'categoria' => 'Motor', 'precio' => 690, 'existencia' => 7],
        'alternador' => ['nombre' => 'Alternador 12 V 160 A', 'numero_parte' => 'DR-8600', 'marca' => 'Delco Remy', 'categoria' => 'Eléctrico', 'precio' => 6900, 'existencia' => 1],
        'marcha' => ['nombre' => 'Motor de arranque', 'numero_parte' => 'DR-3910', 'marca' => 'Delco Remy', 'categoria' => 'Eléctrico', 'precio' => 7400, 'existencia' => 0],
        'bateria' => ['nombre' => 'Batería 12 V 1000 CCA', 'numero_parte' => 'LT-31P', 'marca' => 'LTH', 'categoria' => 'Eléctrico', 'precio' => 3300, 'existencia' => 5],
        'faro' => ['nombre' => 'Faro LED de trabajo', 'numero_parte' => 'TL-LED15', 'marca' => 'Truck-Lite', 'categoria' => 'Eléctrico', 'precio' => 750, 'existencia' => 12],
        'anticongelante' => ['nombre' => 'Anticongelante 50/50 (galón)', 'numero_parte' => 'PR-5050', 'marca' => 'Prestone', 'categoria' => 'Lubricantes', 'precio' => 260, 'existencia' => 20],
    ];

    /** @var array<string, array<string, int>> servicio => [refacción => cantidad] */
    public const KITS = [
        'balatas' => ['balata' => 4, 'liquido' => 1, 'matraca' => 1],
        'clutch' => ['disco' => 1, 'collarin' => 1],
        'suspension' => ['amortiguador' => 2, 'bolsa' => 1],
        'afinacion' => ['aceite' => 2, 'filtro_aceite' => 1, 'filtro_diesel' => 2, 'filtro_aire' => 1],
        'tambores' => ['tambor' => 2, 'camara' => 2, 'liquido' => 1],
        'enfriamiento' => ['bomba_agua' => 1, 'banda' => 1, 'anticongelante' => 4],
        'carga' => ['alternador' => 1, 'marcha' => 1, 'bateria' => 2],
        'luces' => ['faro' => 2],
    ];

    /**
     * Agrega al negocio lo que le falte del catálogo.
     *
     * @return array{servicios: Collection<string, Servicio>, refacciones: Collection<string, Refaccion>}
     */
    public function cargar(Negocio $negocio): array
    {
        $orden = 0;
        $servicios = collect(self::SERVICIOS)->map(
            fn (array $datos): Servicio => $negocio->servicios()->firstOrCreate(['nombre' => $datos['nombre']], $datos + ['orden' => $orden++, 'activo' => true]),
        );

        $refacciones = collect(self::REFACCIONES)->map(
            fn (array $datos): Refaccion => $negocio->refacciones()->firstOrCreate(['numero_parte' => $datos['numero_parte']], $datos + ['activo' => true]),
        );

        foreach ($refacciones as $clave => $refaccion) {
            $this->ponerFoto($refaccion, $clave);
        }

        foreach (self::KITS as $servicio => $piezas) {
            foreach ($piezas as $refaccion => $cantidad) {
                $servicios[$servicio]->piezas()->firstOrCreate(['refaccion_id' => $refacciones[$refaccion]->id], ['cantidad' => $cantidad]);
            }
        }

        // Un servicio sin mecánico no se puede agendar: lo atienden todos los mecánicos activos.
        $mecanicos = $negocio->empleados()->where('activo', true)->pluck('id');

        foreach ($servicios as $servicio) {
            if ($mecanicos->isNotEmpty() && ! $servicio->empleados()->exists()) {
                $servicio->empleados()->sync($mecanicos);
            }
        }

        return ['servicios' => $servicios, 'refacciones' => $refacciones];
    }

    /** Sube la ilustración de la pieza si todavía no tiene foto. */
    private function ponerFoto(Refaccion $refaccion, string $clave): void
    {
        $archivo = database_path("seeders/fotos-refacciones/{$clave}.png");

        if ($refaccion->foto_path || ! is_file($archivo)) {
            return;
        }

        $refaccion->update([
            'foto_path' => Storage::disk('publico')->putFileAs('refacciones', new File($archivo), "demo-{$refaccion->negocio_id}-{$clave}.png", 'public'),
        ]);
    }
}
