<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\MovimientoPuntos;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Puntos del cliente: se suman por visita (con el multiplicador de su membresía) y se canjean por beneficios.
 */
class PuntosService
{
    public function sumar(Cliente $cliente, int $puntos, string $concepto, ?Model $origen = null, ?User $usuario = null): MovimientoPuntos
    {
        if ($puntos <= 0) {
            throw new InvalidArgumentException('Los puntos a sumar deben ser mayores a cero.');
        }

        return $this->registrar($cliente, $puntos, $concepto, $origen, $usuario);
    }

    public function canjear(Cliente $cliente, int $puntos, string $concepto, ?User $usuario = null): MovimientoPuntos
    {
        if ($puntos <= 0) {
            throw new InvalidArgumentException('Los puntos a canjear deben ser mayores a cero.');
        }

        return DB::transaction(function () use ($cliente, $puntos, $concepto, $usuario) {
            // Bloquea al cliente para que dos canjes simultáneos no dejen el saldo en negativo.
            Cliente::whereKey($cliente->id)->lockForUpdate()->first();

            if ($cliente->saldoPuntos() < $puntos) {
                throw new InvalidArgumentException("Saldo insuficiente: el cliente tiene {$cliente->saldoPuntos()} puntos.");
            }

            return $this->registrar($cliente, -$puntos, $concepto, null, $usuario);
        });
    }

    /**
     * Puntos que gana el cliente por una visita: los del negocio por su multiplicador de membresía.
     */
    public function puntosPorVisita(Cliente $cliente): int
    {
        $base = $cliente->negocio->puntos_por_visita;
        $multiplicador = $cliente->membresiaActiva()->with('plan')->first()?->plan->multiplicador_puntos ?? 1.0;
        $multiplicador = (float) $multiplicador;

        return (int) round($base * $multiplicador);
    }

    private function registrar(Cliente $cliente, int $puntos, string $concepto, ?Model $origen, ?User $usuario): MovimientoPuntos
    {
        return $cliente->movimientosPuntos()->create([
            'negocio_id' => $cliente->negocio_id,
            'puntos' => $puntos,
            'concepto' => $concepto,
            'origen_type' => $origen?->getMorphClass(),
            'origen_id' => $origen?->getKey(),
            'user_id' => $usuario?->id,
        ]);
    }
}
