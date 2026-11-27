<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Respuesta que da el servicio de push de Expo en las pruebas.
     * null = acepta todos los mensajes. Una prueba puede cambiarla para simular errores.
     *
     * @var array{0: mixed, 1: int}|null
     */
    protected ?array $respuestaExpo = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas nunca mandan push reales y cualquier otra petición HTTP falla.
        Http::preventStrayRequests();
        Http::fake([
            'exp.host/*' => fn (Request $request) => $this->respuestaExpo
                ? Http::response(...$this->respuestaExpo)
                : Http::response(['data' => array_map(fn () => ['status' => 'ok', 'id' => 'prueba'], $request->data())]),
        ]);
    }
}
