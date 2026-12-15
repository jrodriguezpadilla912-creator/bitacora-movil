<?php

namespace App\Services;

use App\Enums\EstadoPieza;
use App\Models\Cita;
use App\Models\CitaRefaccion;
use App\Models\Refaccion;
use App\Models\Servicio;
use App\Models\ServicioRefaccion;
use Illuminate\Support\Facades\DB;

/**
 * Une el taller con la refaccionaria: cada cita lleva las piezas de su servicio
 * y la tienda las aparta de su existencia para tenerlas listas.
 */
class RefaccionesService
{
    /**
     * Copia el kit del servicio a la cita con los precios de hoy.
     *
     * @param  list<int>  $queTraeElCliente  ids de refacciones que el cliente dijo que trae
     */
    public function copiarKit(Cita $cita, Servicio $servicio, array $queTraeElCliente = []): void
    {
        $piezas = $servicio->piezas()
            ->with(['refaccion' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->filter(fn (ServicioRefaccion $pieza): bool => $pieza->refaccion?->activo === true);

        foreach ($piezas as $pieza) {
            $cita->refacciones()->create([
                'refaccion_id' => $pieza->refaccion_id,
                'nombre' => $pieza->refaccion->nombre,
                'numero_parte' => $pieza->refaccion->numero_parte,
                'cantidad' => $pieza->cantidad,
                'precio_unitario' => $pieza->refaccion->precio,
                'estado' => in_array($pieza->refaccion_id, $queTraeElCliente, true)
                    ? EstadoPieza::LaTraeCliente
                    : EstadoPieza::PorApartar,
            ]);
        }
    }

    /**
     * Aparta de la existencia las piezas que faltan. Lo que no alcanza queda "sobre pedido"
     * y se puede volver a intentar cuando llegue.
     *
     * @return int piezas que siguen sobre pedido
     */
    public function apartar(Cita $cita): int
    {
        return DB::transaction(function () use ($cita): int {
            $pendientes = $cita->refacciones()
                ->whereIn('estado', [EstadoPieza::PorApartar, EstadoPieza::SobrePedido])
                ->get();

            $sobrePedido = 0;

            foreach ($pendientes as $pieza) {
                $refaccion = $pieza->refaccion_id
                    ? Refaccion::withoutGlobalScopes()->lockForUpdate()->find($pieza->refaccion_id)
                    : null;

                if ($refaccion?->alcanzaPara($pieza->cantidad)) {
                    $refaccion->decrement('existencia', $pieza->cantidad);
                    $pieza->update(['estado' => EstadoPieza::Apartada]);
                } else {
                    $pieza->update(['estado' => EstadoPieza::SobrePedido]);
                    $sobrePedido++;
                }
            }

            $cita->unsetRelation('refacciones');

            return $sobrePedido;
        });
    }

    /** La cita se canceló o no llegó: lo apartado regresa al inventario. */
    public function liberar(Cita $cita): void
    {
        DB::transaction(function () use ($cita): void {
            $cita->refacciones()
                ->whereIn('estado', [EstadoPieza::Apartada, EstadoPieza::PorApartar, EstadoPieza::SobrePedido])
                ->get()
                ->each(function (CitaRefaccion $pieza): void {
                    if ($pieza->estado === EstadoPieza::Apartada && $pieza->refaccion_id) {
                        Refaccion::withoutGlobalScopes()->whereKey($pieza->refaccion_id)->increment('existencia', $pieza->cantidad);
                    }

                    $pieza->update(['estado' => EstadoPieza::Liberada]);
                });

            $cita->unsetRelation('refacciones');
        });
    }
}
