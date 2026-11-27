<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Enums\EstadoSuscripcion;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Negocio;
use App\Models\PlanMembresia;
use App\Models\Servicio;
use App\Services\AgendaService;
use App\Services\MembresiaService;
use App\Services\PuntosService;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAppMovilTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Servicio $servicio;

    private Empleado $mecanico;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-30 07:00'); // lunes

        $this->negocio = Negocio::factory()->conPlan('profesional')->create([
            'nombre_negocio' => 'Refaccionaria El Trailero',
            'color_primario' => '#DC2626',
        ]);
        $this->servicio = Servicio::factory()->for($this->negocio)->create(['nombre' => 'Diagnóstico', 'duracion_minutos' => 60, 'precio' => 650]);
        $this->mecanico = Empleado::factory()->for($this->negocio)->create(['nombre' => 'Juan', 'telefono' => '8110000000']);
        $this->mecanico->servicios()->attach($this->servicio);
    }

    private function clienteConSesion(): Cliente
    {
        $cliente = Cliente::factory()->for($this->negocio)->create(['password' => 'clave-segura-1']);
        Sanctum::actingAs($cliente);

        return $cliente;
    }

    public function test_consultar_branding_del_negocio_por_codigo(): void
    {
        $this->getJson("/api/v1/negocios/{$this->negocio->slug}")
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Refaccionaria El Trailero')
            ->assertJsonPath('data.colores.primario', '#DC2626')
            ->assertJsonPath('data.disponible', true)
            ->assertJsonCount(7, 'data.horarios')
            ->assertJsonPath('data.horarios.0.dia', 'Lunes')
            ->assertJsonPath('data.horarios.0.abre', '08:00');

        $this->getJson('/api/v1/negocios/no-existe')->assertNotFound();
    }

    public function test_registro_login_y_logout(): void
    {
        $registro = $this->postJson("/api/v1/negocios/{$this->negocio->slug}/registro", [
            'nombre' => 'Pedro Ramírez',
            'email' => 'pedro@demo.test',
            'telefono' => '8112345678',
            'unidad' => 'Kenworth T680 2019',
            'password' => 'clave-segura-1',
            'password_confirmation' => 'clave-segura-1',
            'dispositivo' => 'Android de Pedro',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'cliente' => ['id', 'nombre', 'puntos'], 'negocio' => ['codigo', 'colores']])
            ->assertJsonPath('cliente.nombre', 'Pedro Ramírez');

        $cliente = Cliente::where('email', 'pedro@demo.test')->first();
        $this->assertSame($this->negocio->id, $cliente->negocio_id);

        // Con el token devuelto se puede usar la app.
        $this->withToken($registro->json('token'))->getJson('/api/v1/yo')->assertOk()->assertJsonPath('cliente.email', 'pedro@demo.test');

        // Correo repetido en el mismo negocio.
        $this->postJson("/api/v1/negocios/{$this->negocio->slug}/registro", [
            'nombre' => 'Otro', 'email' => 'pedro@demo.test', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        // Login correcto e incorrecto.
        $this->postJson("/api/v1/negocios/{$this->negocio->slug}/login", ['email' => 'pedro@demo.test', 'password' => 'mal'])
            ->assertUnprocessable();
        $login = $this->postJson("/api/v1/negocios/{$this->negocio->slug}/login", ['email' => 'pedro@demo.test', 'password' => 'clave-segura-1'])
            ->assertOk();

        // Logout invalida ese token.
        $this->withToken($login->json('token'))->postJson('/api/v1/logout')->assertOk();
        $this->assertSame(1, $cliente->tokens()->count());
    }

    public function test_login_en_otra_refaccionaria_no_funciona(): void
    {
        Cliente::factory()->for($this->negocio)->create(['email' => 'pedro@demo.test', 'password' => 'clave-segura-1']);
        $otro = Negocio::factory()->conPlan()->create();

        $this->postJson("/api/v1/negocios/{$otro->slug}/login", ['email' => 'pedro@demo.test', 'password' => 'clave-segura-1'])
            ->assertUnprocessable();
    }

    public function test_sin_token_no_hay_acceso(): void
    {
        $this->getJson('/api/v1/yo')->assertUnauthorized();
        $this->getJson('/api/v1/citas')->assertUnauthorized();
    }

    public function test_negocio_sin_plan_vigente_bloquea_la_app(): void
    {
        $this->clienteConSesion();
        $this->negocio->suscripciones()->update(['estado' => EstadoSuscripcion::Vencida]);

        $this->getJson('/api/v1/yo')->assertForbidden()->assertJsonPath('motivo', 'negocio_no_disponible');
        $this->postJson("/api/v1/negocios/{$this->negocio->slug}/registro", [
            'nombre' => 'X', 'email' => 'x@demo.test', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1',
        ])->assertForbidden();
    }

    public function test_cliente_desactivado_no_puede_usar_la_app(): void
    {
        $cliente = $this->clienteConSesion();
        $cliente->update(['activo' => false]);

        $this->getJson('/api/v1/yo')->assertForbidden()->assertJsonPath('motivo', 'cliente_inactivo');
    }

    public function test_servicios_y_disponibilidad(): void
    {
        $this->clienteConSesion();
        Servicio::factory()->for($this->negocio)->create(['nombre' => 'Sin mecánico']); // no aparece: nadie lo hace

        $this->getJson('/api/v1/servicios')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Diagnóstico')
            ->assertJsonPath('data.0.mecanicos.0.nombre', 'Juan')
            ->assertJsonMissingPath('data.0.mecanicos.0.telefono'); // datos privados del mecánico no salen

        $this->getJson("/api/v1/disponibilidad?servicio_id={$this->servicio->id}&fecha=2026-11-30")
            ->assertOk()
            ->assertJsonPath('horarios.0.inicio', '2026-11-30 08:00')
            ->assertJsonPath('horarios.0.mecanicos.0.nombre', 'Juan')
            ->assertJsonCount(19, 'horarios');

        $this->getJson("/api/v1/disponibilidad?servicio_id={$this->servicio->id}&fecha=2026-11-01")
            ->assertUnprocessable()->assertJsonValidationErrors('fecha');
    }

    public function test_agendar_ver_y_cancelar_cita_desde_la_app(): void
    {
        $cliente = $this->clienteConSesion();

        $respuesta = $this->postJson('/api/v1/citas', [
            'servicio_id' => $this->servicio->id,
            'inicio' => '2026-11-30 10:00',
            'notas' => 'Truena la suspensión',
        ])->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')
            ->assertJsonPath('data.mecanico.nombre', 'Juan')
            ->assertJsonPath('data.se_puede_cancelar', true);

        $citaId = $respuesta->json('data.id');
        $this->assertSame('app', Cita::find($citaId)->origen);

        // Ese horario ya no se ofrece ni se puede tomar otra vez.
        $this->postJson('/api/v1/citas', ['servicio_id' => $this->servicio->id, 'inicio' => '2026-11-30 10:30'])
            ->assertUnprocessable()->assertJsonValidationErrors('inicio');

        $this->getJson('/api/v1/citas')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/citas/{$citaId}")->assertOk()->assertJsonPath('data.notas_cliente', 'Truena la suspensión');

        $this->postJson("/api/v1/citas/{$citaId}/cancelar", ['motivo' => 'Se me cruzó un viaje'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelada');

        $this->getJson('/api/v1/citas')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/citas?tipo=historial')->assertJsonCount(1, 'data');
        $this->assertSame(1, $cliente->citas()->count());
    }

    public function test_no_puede_ver_ni_cancelar_citas_de_otro_cliente(): void
    {
        $otro = Cliente::factory()->for($this->negocio)->create();
        $ajena = app(AgendaService::class)->agendar($otro, $this->servicio, Carbon::parse('2026-11-30 10:00'));
        $this->clienteConSesion();

        $this->getJson("/api/v1/citas/{$ajena->id}")->assertNotFound();
        $this->postJson("/api/v1/citas/{$ajena->id}/cancelar")->assertNotFound();
        $this->assertSame(EstadoCita::Confirmada, $ajena->fresh()->estado);
    }

    public function test_no_puede_agendar_servicios_de_otro_negocio(): void
    {
        $this->clienteConSesion();
        $servicioAjeno = Servicio::factory()->for(Negocio::factory()->conPlan())->create();

        $this->postJson('/api/v1/citas', ['servicio_id' => $servicioAjeno->id, 'inicio' => '2026-11-30 10:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('servicio_id');
    }

    public function test_membresia_visitas_y_puntos(): void
    {
        $cliente = $this->clienteConSesion();
        $plan = PlanMembresia::factory()->for($this->negocio)->create(['nombre' => 'Flotilla', 'multiplicador_puntos' => '2.0']);
        app(MembresiaService::class)->asignar($cliente, $plan);

        $agenda = app(AgendaService::class);
        $cita = $agenda->agendar($cliente, $this->servicio, Carbon::parse('2026-11-30 10:00'));
        $agenda->terminar($cita, 'Todo en orden');
        app(PuntosService::class)->canjear($cliente, 5, 'Café gratis');

        $this->getJson('/api/v1/membresia')
            ->assertOk()
            ->assertJsonPath('actual.plan.nombre', 'Flotilla')
            ->assertJsonPath('actual.fecha_fin', '2026-12-29')
            ->assertJsonCount(1, 'planes_disponibles');

        $this->getJson('/api/v1/citas?tipo=visitas')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.puntos_otorgados', 20)
            ->assertJsonPath('data.0.notas_taller', 'Todo en orden');

        $this->getJson('/api/v1/puntos')
            ->assertOk()
            ->assertJsonPath('saldo', 15)
            ->assertJsonPath('puntos_por_visita', 20)
            ->assertJsonCount(2, 'movimientos.data');

        $this->getJson('/api/v1/yo')
            ->assertJsonPath('cliente.puntos', 15)
            ->assertJsonPath('cliente.visitas', 1)
            ->assertJsonPath('cliente.membresia.plan.nombre', 'Flotilla');
    }

    public function test_actualizar_perfil_y_contrasena(): void
    {
        $cliente = $this->clienteConSesion();

        $this->patchJson('/api/v1/yo', ['unidad' => 'Volvo VNL 2022'])->assertOk()->assertJsonPath('data.unidad', 'Volvo VNL 2022');

        $this->patchJson('/api/v1/yo', ['password' => 'nueva-clave-99', 'password_confirmation' => 'nueva-clave-99', 'password_actual' => 'mal'])
            ->assertUnprocessable()->assertJsonValidationErrors('password_actual');

        $this->patchJson('/api/v1/yo', ['password' => 'nueva-clave-99', 'password_confirmation' => 'nueva-clave-99', 'password_actual' => 'clave-segura-1'])
            ->assertOk();

        $this->assertTrue(password_verify('nueva-clave-99', $cliente->fresh()->password));
    }
}
