<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginClienteRequest;
use App\Http\Requests\Api\RegistroClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Http\Resources\NegocioResource;
use App\Models\Cliente;
use App\Models\Negocio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Cuentas de los clientes en la app: cada cliente pertenece a una refaccionaria (por su código).
 */
class AuthController extends Controller
{
    public function registro(RegistroClienteRequest $request, Negocio $negocio): JsonResponse
    {
        if (! $negocio->disponibleEnApp()) {
            return $this->noDisponible();
        }

        if ($negocio->disponibles('clientes') === 0) {
            return response()->json(['message' => 'Esta refaccionaria no está aceptando registros nuevos. Pídeles que te den de alta.'], 403);
        }

        $cliente = $negocio->clientes()->create($request->safe()->except('dispositivo', 'password_confirmation'));

        return $this->respuestaConToken($cliente, $request->input('dispositivo'), 201);
    }

    public function login(LoginClienteRequest $request, Negocio $negocio): JsonResponse
    {
        $cliente = $negocio->clientes()->where('email', $request->input('email'))->first();

        if (! $cliente || ! $cliente->password || ! Hash::check($request->input('password'), $cliente->password)) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 422);
        }

        if (! $cliente->activo) {
            return response()->json(['message' => 'Tu cuenta está desactivada. Comunícate con la refaccionaria.'], 403);
        }

        if (! $negocio->disponibleEnApp()) {
            return $this->noDisponible();
        }

        return $this->respuestaConToken($cliente, $request->input('dispositivo'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function respuestaConToken(Cliente $cliente, ?string $dispositivo, int $status = 200): JsonResponse
    {
        $token = $cliente->createToken($dispositivo ?: 'app-movil')->plainTextToken;
        $cliente->load(['negocio.horarios', 'membresiaActiva.plan']);

        return response()->json([
            'token' => $token,
            'tipo' => 'Bearer',
            'cliente' => new ClienteResource($cliente),
            'negocio' => new NegocioResource($cliente->negocio),
        ], $status);
    }

    private function noDisponible(): JsonResponse
    {
        return response()->json([
            'message' => 'La app de esta refaccionaria no está disponible por el momento.',
            'motivo' => 'negocio_no_disponible',
        ], 403);
    }
}
