<?php

namespace App\Services;

use App\Models\Aviso;
use App\Models\Cliente;
use App\Models\Dispositivo;
use App\Models\Promocion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Avisos a los clientes de la app: se guardan en su bandeja y se envían por push
 * (servicio de Expo) a sus celulares registrados. Si el push falla, el aviso igual
 * queda en la bandeja y nada más se interrumpe.
 */
class NotificadorCliente
{
    public const URL_EXPO = 'https://exp.host/--/api/v2/push/send';

    /** Expo acepta hasta 100 mensajes por petición. */
    private const LOTE = 100;

    /**
     * @param  array<string, mixed>  $datos  datos para abrir la pantalla correcta al tocar el aviso (ej. cita_id)
     */
    public function avisar(Cliente $cliente, string $tipo, string $titulo, string $mensaje, array $datos = []): Aviso
    {
        $aviso = $cliente->avisos()->create([
            'negocio_id' => $cliente->negocio_id,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'datos' => $datos ?: null,
        ]);

        $this->enviarPush($cliente->dispositivos()->pluck('token'), $aviso);

        return $aviso;
    }

    /**
     * Envía una promoción a muchos clientes.
     *
     * @param  Collection<int, Cliente>  $clientes
     * @return int cuántos push aceptó Expo
     */
    public function enviarPromocion(Promocion $promocion, Collection $clientes): int
    {
        $enviados = 0;

        foreach ($clientes->chunk(self::LOTE) as $lote) {
            $avisos = $lote->map(fn (Cliente $c) => $c->avisos()->create([
                'negocio_id' => $promocion->negocio_id,
                'tipo' => 'promocion',
                'titulo' => $promocion->titulo,
                'mensaje' => $promocion->mensaje,
                'promocion_id' => $promocion->id,
            ]));

            $tokens = Dispositivo::whereIn('cliente_id', $lote->pluck('id'))->pluck('token');
            $enviados += $this->enviarPush($tokens, $avisos->first());
        }

        return $enviados;
    }

    /**
     * @param  Collection<int, string>  $tokens
     * @return int mensajes aceptados por Expo
     */
    private function enviarPush(Collection $tokens, Aviso $aviso): int
    {
        if ($tokens->isEmpty() || ! config('gestor.push_habilitado')) {
            return 0;
        }

        $aceptados = 0;

        foreach ($tokens->values()->chunk(self::LOTE) as $lote) {
            $lote = $lote->values();
            $mensajes = $lote->map(fn (string $token): array => [
                'to' => $token,
                'title' => $aviso->titulo,
                'body' => $aviso->mensaje,
                'sound' => 'default',
                'channelId' => 'default',
                'priority' => 'high',
                'data' => ['aviso_id' => $aviso->id, 'tipo' => $aviso->tipo] + ($aviso->datos ?? []),
            ])->all();

            try {
                $respuesta = Http::timeout(10)
                    ->acceptJson()
                    ->when(config('services.expo.access_token'), fn ($http, $token) => $http->withToken($token))
                    ->post(self::URL_EXPO, $mensajes);

                foreach ($respuesta->json('data', []) as $i => $ticket) {
                    if (($ticket['status'] ?? null) === 'ok') {
                        $aceptados++;
                    } elseif (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                        // La app se desinstaló o el permiso se quitó: ya no se le manda.
                        Dispositivo::where('token', $lote[$i] ?? null)->delete();
                    }
                }
            } catch (Throwable $e) {
                Log::warning('No se pudo enviar push con Expo', ['aviso' => $aviso->id, 'error' => $e->getMessage()]);
            }
        }

        return $aceptados;
    }
}
