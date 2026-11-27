<?php

namespace Tests\Feature;

use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Services\SuscripcionService;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SuscripcionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-26');
    }

    private function servicio(): SuscripcionService
    {
        return app(SuscripcionService::class);
    }

    public function test_negocio_recibe_codigo_unico_a_partir_del_nombre(): void
    {
        $a = Negocio::factory()->create(['nombre_negocio' => 'Refacciones Diésel del Norte']);
        $b = Negocio::factory()->create(['nombre_negocio' => 'Refacciones Diésel del Norte']);

        $this->assertSame('refacciones-diesel-del-norte', $a->slug);
        $this->assertSame('refacciones-diesel-del-norte-2', $b->slug);
    }

    public function test_contratar_crea_suscripcion_pendiente_con_precio_del_plan(): void
    {
        $negocio = Negocio::factory()->create();
        $plan = Plan::where('slug', 'profesional')->first();
        $periodo = Periodo::where('meses', 6)->first();

        $s = $this->servicio()->contratar($negocio, $plan, $periodo);

        $this->assertSame(EstadoSuscripcion::Pendiente, $s->estado);
        $this->assertEquals(4899, $s->precio);
        $this->assertNull($s->fecha_inicio);
    }

    public function test_pago_activa_la_suscripcion_por_la_duracion_del_periodo(): void
    {
        $negocio = Negocio::factory()->create();
        $s = $this->servicio()->contratar($negocio, Plan::first(), Periodo::where('meses', 12)->first());

        $this->servicio()->registrarPago($s, MetodoPago::Transferencia, 'SPEI-123');
        $s->refresh();

        $this->assertSame(EstadoSuscripcion::Activa, $s->estado);
        $this->assertSame('2026-11-26', $s->fecha_inicio->toDateString());
        $this->assertSame('2027-11-25', $s->fecha_fin->toDateString());
        $this->assertCount(1, $s->pagos);
    }

    public function test_renovacion_anticipada_empieza_al_terminar_la_vigente(): void
    {
        $negocio = Negocio::factory()->create();
        $mes = Periodo::where('meses', 1)->first();

        $primera = $this->servicio()->contratar($negocio, Plan::first(), $mes);
        $this->servicio()->registrarPago($primera, MetodoPago::Efectivo);

        $segunda = $this->servicio()->contratar($negocio, Plan::first(), $mes);
        $this->servicio()->registrarPago($segunda, MetodoPago::Efectivo);
        $segunda->refresh();

        $this->assertSame('2026-12-26', $segunda->fecha_inicio->toDateString());
        $this->assertSame('2027-01-25', $segunda->fecha_fin->toDateString());
    }

    public function test_marcar_vencidas(): void
    {
        $negocio = Negocio::factory()->create();
        $s = $this->servicio()->contratar($negocio, Plan::first(), Periodo::where('meses', 1)->first());
        $this->servicio()->registrarPago($s, MetodoPago::Efectivo);

        Carbon::setTestNow('2027-01-01');
        $this->artisan('suscripciones:vencer')->assertSuccessful();

        $this->assertSame(EstadoSuscripcion::Vencida, $s->refresh()->estado);
    }

    public function test_suscripcion_activa_trae_plan_y_modulos(): void
    {
        $negocio = Negocio::factory()->create();
        $plan = Plan::where('slug', 'basico')->first();
        $s = $this->servicio()->contratar($negocio, $plan, Periodo::where('meses', 1)->first());
        $this->servicio()->registrarPago($s, MetodoPago::Tarjeta);

        $activa = $negocio->suscripcionActiva()->with('plan.modulos')->first();

        $this->assertSame('basico', $activa->plan->slug);
        $this->assertSame('2026-12-25', $activa->fecha_fin->toDateString());
        $this->assertSame(3, $activa->plan->max_empleados);
        $this->assertEqualsCanonicalizing(['agenda', 'personal', 'app_marca', 'membresias'], $activa->plan->modulos->pluck('clave')->all());
    }

    public function test_sin_pago_no_hay_suscripcion_activa(): void
    {
        $negocio = Negocio::factory()->create();
        $this->servicio()->contratar($negocio, Plan::first(), Periodo::first());

        $this->assertNull($negocio->suscripcionActiva()->first());
    }
}
