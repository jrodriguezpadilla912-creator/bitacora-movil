<?php

namespace Tests\Feature;

use App\Filament\Negocio\Resources\Promocions\Pages\CreatePromocion;
use App\Models\Aviso;
use App\Models\Cliente;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Negocio;
use App\Models\PlanMembresia;
use App\Models\Servicio;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\MembresiaService;
use Database\Seeders\CatalogoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Servicio $servicio;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-30 07:00'); // lunes

        $this->negocio = Negocio::factory()->conPlan('empresarial')->create();
        $this->servicio = Servicio::factory()->for($this->negocio)->create(['nombre' => 'Diagnóstico', 'duracion_minutos' => 60]);
        $mecanico = Empleado::factory()->for($this->negocio)->create();
        $mecanico->servicios()->attach($this->servicio);
        $this->cliente = Cliente::factory()->for($this->negocio)->create();
        $this->cliente->dispositivos()->create(['token' => 'ExponentPushToken[cliente-1]', 'plataforma' => 'android']);
    }

    private function agendar(string $hora, string $origen = 'app')
    {
        return app(AgendaService::class)->agendar($this->cliente, $this->servicio, Carbon::parse("2026-11-30 {$hora}"), origen: $origen);
    }

    public function test_confirmar_cita_avisa_en_la_app_y_manda_push(): void
    {
        $cita = $this->agendar('10:00');
        $this->assertSame(0, Aviso::count()); // pedirla desde la app no le avisa a él mismo

        app(AgendaService::class)->confirmar($cita);

        $aviso = $this->cliente->avisos()->first();
        $this->assertSame('cita_confirmada', $aviso->tipo);
        $this->assertSame($cita->id, $aviso->datos['cita_id']);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://exp.host/--/api/v2/push/send'
            && $r[0]['to'] === 'ExponentPushToken[cliente-1]'
            && $r[0]['title'] === 'Tu cita fue confirmada'
            && $r[0]['data']['cita_id'] === $cita->id);
    }

    public function test_agendar_desde_el_taller_terminar_y_cancelar_avisan(): void
    {
        $agenda = app(AgendaService::class);

        $cita = $this->agendar('10:00', 'panel');
        $agenda->terminar($cita);
        $otra = $this->agendar('12:00', 'panel');
        $agenda->cancelar($otra, 'Falta de refacción');

        $this->assertSame(
            ['cita_agendada', 'cita_terminada', 'cita_agendada', 'cita_cancelada'],
            $this->cliente->avisos()->orderBy('id')->pluck('tipo')->all(),
        );
        $this->assertStringContainsString('Ganaste 10 puntos', $this->cliente->avisos()->where('tipo', 'cita_terminada')->value('mensaje'));
        $this->assertStringContainsString('Falta de refacción', $this->cliente->avisos()->where('tipo', 'cita_cancelada')->value('mensaje'));
    }

    public function test_si_el_cliente_cancela_desde_la_app_no_se_le_avisa_a_el(): void
    {
        $cita = $this->agendar('10:00');
        Sanctum::actingAs($this->cliente);

        $this->postJson("/api/v1/citas/{$cita->id}/cancelar")->assertOk();

        $this->assertSame(0, Aviso::count());
    }

    public function test_recordatorio_una_sola_vez_para_citas_confirmadas_proximas(): void
    {
        $agenda = app(AgendaService::class);
        $hoy = $this->agendar('10:00', 'panel');
        $pendiente = $this->agendar('12:00'); // por confirmar: no se recuerda
        Aviso::query()->delete();

        $this->artisan('citas:recordatorios')->expectsOutputToContain('Recordatorios enviados: 1')->assertSuccessful();
        $this->artisan('citas:recordatorios')->expectsOutputToContain('Recordatorios enviados: 0')->assertSuccessful();

        $aviso = $this->cliente->avisos()->first();
        $this->assertSame('recordatorio', $aviso->tipo);
        $this->assertStringStartsWith('Hoy a las 10:00', $aviso->mensaje);
        $this->assertNotNull($hoy->fresh()->recordatorio_enviado_en);
        $this->assertNull($pendiente->fresh()->recordatorio_enviado_en);
    }

    public function test_membresia_activada_y_por_vencer_avisan(): void
    {
        $plan = PlanMembresia::factory()->for($this->negocio)->create(['nombre' => 'Flotilla', 'duracion_meses' => 1]);
        app(MembresiaService::class)->asignar($this->cliente, $plan); // vence 29/12

        Carbon::setTestNow('2026-12-26 10:00');
        $this->artisan('membresias:avisar')->expectsOutputToContain(': 1')->assertSuccessful();

        $this->assertSame(['membresia', 'membresia_por_vencer'], $this->cliente->avisos()->orderBy('id')->pluck('tipo')->all());
    }

    public function test_token_no_registrado_se_borra(): void
    {
        $this->respuestaExpo = [['data' => [
            ['status' => 'error', 'message' => 'not registered', 'details' => ['error' => 'DeviceNotRegistered']],
        ]], 200];

        app(AgendaService::class)->confirmar($this->agendar('10:00'));

        $this->assertSame(0, Dispositivo::count());
        $this->assertSame(1, Aviso::count()); // el aviso igual queda en la bandeja
    }

    public function test_si_expo_falla_el_flujo_no_se_rompe(): void
    {
        $this->respuestaExpo = ['caído', 500];

        $cita = app(AgendaService::class)->confirmar($this->agendar('10:00'));

        $this->assertSame('confirmada', $cita->estado->value);
        $this->assertSame(1, Aviso::count());
    }

    public function test_api_registrar_dispositivo_y_bandeja_de_avisos(): void
    {
        Sanctum::actingAs($this->cliente);

        $this->postJson('/api/v1/dispositivos', ['token' => 'no-es-token'])->assertUnprocessable();
        $this->postJson('/api/v1/dispositivos', ['token' => 'ExponentPushToken[nuevo]', 'plataforma' => 'ios'])->assertOk();
        $this->assertSame(2, $this->cliente->dispositivos()->count());

        app(AgendaService::class)->confirmar($this->agendar('10:00'));
        app(AgendaService::class)->confirmar($this->agendar('12:00'));

        $respuesta = $this->getJson('/api/v1/avisos')->assertOk()->assertJsonPath('no_leidos', 2);
        $id = $respuesta->json('avisos.data.0.id');

        $this->postJson("/api/v1/avisos/{$id}/leer")->assertOk()->assertJsonPath('data.leido', true);
        $this->getJson('/api/v1/yo')->assertJsonPath('cliente.avisos_no_leidos', 1);
        $this->postJson('/api/v1/avisos/leer-todos')->assertOk();
        $this->getJson('/api/v1/avisos')->assertJsonPath('no_leidos', 0);

        $this->postJson('/api/v1/dispositivos/quitar', ['token' => 'ExponentPushToken[nuevo]'])->assertOk();
        $this->assertSame(1, $this->cliente->dispositivos()->count());
    }

    public function test_no_puede_leer_avisos_de_otro_cliente(): void
    {
        $otro = Cliente::factory()->for($this->negocio)->create();
        $ajeno = $otro->avisos()->create(['negocio_id' => $this->negocio->id, 'tipo' => 'x', 'titulo' => 'x', 'mensaje' => 'x']);
        Sanctum::actingAs($this->cliente);

        $this->postJson("/api/v1/avisos/{$ajeno->id}/leer")->assertNotFound();
    }

    public function test_enviar_promocion_por_segmento_desde_el_panel(): void
    {
        $plan = PlanMembresia::factory()->for($this->negocio)->create();
        app(MembresiaService::class)->asignar($this->cliente, $plan);
        $sinMembresia = Cliente::factory()->for($this->negocio)->create();
        $sinMembresia->dispositivos()->create(['token' => 'ExponentPushToken[cliente-2]']);
        Aviso::query()->delete();

        $this->actingAs(User::factory()->create(['negocio_id' => $this->negocio->id]));
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($this->negocio);
        Filament::bootCurrentPanel();

        Livewire::test(CreatePromocion::class)
            ->fillForm(['titulo' => '20% en balatas', 'mensaje' => 'Solo esta semana', 'segmento' => 'con_membresia'])
            ->call('create')
            ->assertHasNoFormErrors();

        $promo = $this->negocio->promociones()->first();
        $this->assertSame(1, $promo->destinatarios);
        $this->assertSame(1, $promo->enviados_push);
        $this->assertSame(1, $this->cliente->avisos()->where('tipo', 'promocion')->count());
        $this->assertSame(0, $sinMembresia->avisos()->count());
    }

    public function test_plan_sin_modulo_de_promociones_no_puede_enviarlas(): void
    {
        $negocio = Negocio::factory()->conPlan('basico')->create();
        $this->actingAs(User::factory()->create(['negocio_id' => $negocio->id]));

        $this->get("/negocio/{$negocio->slug}/promociones")->assertOk()->assertSee('no incluye promociones');
        $this->get("/negocio/{$negocio->slug}/promociones/create")->assertForbidden();
    }
}
