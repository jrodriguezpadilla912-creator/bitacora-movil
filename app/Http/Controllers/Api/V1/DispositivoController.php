<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Registra el celular del cliente para recibir notificaciones push (token de Expo).
 */
class DispositivoController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string', 'max:255', 'regex:/^(Exponent|Expo)PushToken\[.+\]$/'],
            'plataforma' => ['nullable', 'in:android,ios'],
        ], ['token.regex' => 'El token de notificaciones no es válido.']);

        // Si el celular estaba ligado a otra cuenta (otra persona inició sesión en él), pasa a esta.
        Dispositivo::updateOrCreate(
            ['token' => $datos['token']],
            ['cliente_id' => $request->user()->id, 'plataforma' => $datos['plataforma'] ?? null, 'ultimo_uso' => now()],
        );

        return response()->json(['message' => 'Notificaciones activadas en este celular.']);
    }

    /** Al cerrar sesión: este celular deja de recibir avisos de la cuenta. */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['token' => ['required', 'string']]);

        $request->user()->dispositivos()->where('token', $request->input('token'))->delete();

        return response()->json(['message' => 'Notificaciones desactivadas en este celular.']);
    }
}
