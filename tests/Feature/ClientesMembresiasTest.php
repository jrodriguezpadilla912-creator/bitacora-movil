<?php

namespace Tests\Feature;

use App\Enums\EstadoMembresia;
use App\Enums\MetodoPago;
use App\Filament\Negocio\Resources\Clientes\Pages\CreateCliente;
use App\Filament\Negocio\Resources\Clientes\Pages\ListClientes;
use App\Filament\Negocio\Resources\Clientes\Pages\ViewCliente;
use App\Filament\Negocio\Resources\PlanMembresias\Pages\CreatePlanMembresia;
use App\Models\Cliente;
use App\Models\Negocio;
use App\Models\PlanMembresia;
use App\Models\User;
use App\Services\MembresiaService;
use App\Services\PuntosService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ClientesMembresiasTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-26');
        $this->negocio = Negocio::factory()->conPlan('profesional')->create();
    }

    private function entrar(): void
    {
        $this->actingAs(User::factory()->create(['negocio_id' => $this->negocio->id]));
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($this->negocio);
        Filament::bootCurrentPanel();
    }

    private function plan(array $datos = []): PlanMembresia
    {
        return PlanMembresia::factory()->for($this->negocio)->create($datos);
    }

    public function test_asignar_membresia_activa_por_la_duracion_del_plan(): void
    {
        $cliente = Cliente::factory()->for($this->negocio)->create();

        $m = app(MembresiaService::class)->asignar($cliente, $this->plan(['duracion_meses' => 12, 'precio' => 2999]), MetodoPago::Efectivo);

        $this->assertSame(EstadoMembresia::Activa, $m->estado);
        $this->assertSame('2026-11-26', $m->fecha_inicio->toDateString());
        $this->assertSame('2027-11-25', $m->fecha_fin->toDateString());
        $this->assertEquals(2999, $m->precio);
        $this->assertTrue($cliente->membresiaActiva->is($m));
    }

    public function test_renovar_antes_de_vencer_queda_programada_sin_perder_dias(): void
    {
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $plan = $this->plan(['duracion_meses' => 1]);
        $servicio = app(MembresiaService::class);

        $actual = $servicio->asignar($cliente, $plan);           // 26/11 al 25/12
        $renovacion = $servicio->asignar($cliente, $plan);       // 26/12 al 25/01

        $this->assertSame(EstadoMembresia::Programada, $renovacion->estado);
        $this->assertSame('2026-12-26', $renovacion->fecha_inicio->toDateString());
        $this->assertSame('2027-01-25', $renovacion->fecha_fin->toDateString());
        $this->assertSame($actual->id, $renovacion->renovacion_de_id);

        // El día que termina la actual, la tarea diaria hace el relevo.
        Carbon::setTestNow('2026-12-26');
        $this->artisan('membresias:actualizar')->assertSuccessful();

        $this->assertSame(EstadoMembresia::Vencida, $actual->refresh()->estado);
        $this->assertSame(EstadoMembresia::Activa, $renovacion->refresh()->estado);
        $this->assertTrue($cliente->membresiaActiva()->first()->is($renovacion));
    }

    public function test_no_se_puede_asignar_plan_de_otro_negocio(): void
    {
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $planAjeno = PlanMembresia::factory()->for(Negocio::factory())->create();

        $this->expectException(InvalidArgumentException::class);
        app(MembresiaService::class)->asignar($cliente, $planAjeno);
    }

    public function test_puntos_por_visita_usan_el_multiplicador_de_la_membresia(): void
    {
        $this->negocio->update(['puntos_por_visita' => 10]);
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $puntos = app(PuntosService::class);

        $this->assertSame(10, $puntos->puntosPorVisita($cliente));

        app(MembresiaService::class)->asignar($cliente, $this->plan(['multiplicador_puntos' => '2.0']));

        $this->assertSame(20, $puntos->puntosPorVisita($cliente->fresh()));
    }

    public function test_canjear_puntos_no_deja_saldo_negativo(): void
    {
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $puntos = app(PuntosService::class);
        $puntos->sumar($cliente, 50, 'Visita');
        $puntos->canjear($cliente, 30, 'Lavado gratis');

        $this->assertSame(20, $cliente->saldoPuntos());

        $this->expectException(InvalidArgumentException::class);
        $puntos->canjear($cliente, 21, 'Demasiados');
    }

    public function test_pantallas_de_clientes_y_planes_cargan(): void
    {
        $this->entrar();
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $plan = $this->plan();
        $slug = $this->negocio->slug;

        foreach ([
            "/negocio/{$slug}/clientes",
            "/negocio/{$slug}/clientes/create",
            "/negocio/{$slug}/clientes/{$cliente->id}",
            "/negocio/{$slug}/clientes/{$cliente->id}/edit",
            "/negocio/{$slug}/planes-membresia",
            "/negocio/{$slug}/planes-membresia/create",
            "/negocio/{$slug}/planes-membresia/{$plan->id}/edit",
            "/negocio/{$slug}/profile",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_crear_cliente_desde_el_panel(): void
    {
        $this->entrar();

        Livewire::test(CreateCliente::class)
            ->fillForm(['nombre' => 'Pedro Ramírez', 'email' => 'pedro@demo.test', 'password' => 'clave-segura-1'])
            ->call('create')
            ->assertHasNoFormErrors();

        $cliente = Cliente::where('email', 'pedro@demo.test')->first();
        $this->assertSame($this->negocio->id, $cliente->negocio_id);
        $this->assertTrue(Hash::check('clave-segura-1', $cliente->password));
    }

    public function test_correo_repetido_solo_dentro_del_mismo_negocio(): void
    {
        Cliente::factory()->for($this->negocio)->create(['email' => 'repetido@demo.test']);
        Cliente::factory()->for(Negocio::factory())->create(['email' => 'otro@demo.test']);
        $this->entrar();

        Livewire::test(CreateCliente::class)
            ->fillForm(['nombre' => 'Duplicado', 'email' => 'repetido@demo.test'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);

        // El mismo correo sí puede ser cliente de otra refaccionaria.
        Livewire::test(CreateCliente::class)
            ->fillForm(['nombre' => 'También cliente aquí', 'email' => 'otro@demo.test'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_cada_negocio_solo_ve_sus_clientes(): void
    {
        $propio = Cliente::factory()->for($this->negocio)->create();
        $ajeno = Cliente::factory()->for(Negocio::factory())->create();
        $this->entrar();

        Livewire::test(ListClientes::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$propio])
            ->assertCanNotSeeTableRecords([$ajeno]);

        $this->get("/negocio/{$this->negocio->slug}/clientes/{$ajeno->id}")->assertNotFound();
    }

    public function test_filtros_de_membresia_en_la_lista_de_clientes(): void
    {
        $plan = $this->plan();
        $conPlan = Cliente::factory()->for($this->negocio)->create();
        $sinPlan = Cliente::factory()->for($this->negocio)->create();
        app(MembresiaService::class)->asignar($conPlan, $plan);
        $this->entrar();

        Livewire::test(ListClientes::class)
            ->call('loadTable')
            ->filterTable('con_membresia', true)
            ->assertCanSeeTableRecords([$conPlan])
            ->assertCanNotSeeTableRecords([$sinPlan])
            ->filterTable('con_membresia', false)
            ->assertCanSeeTableRecords([$sinPlan])
            ->assertCanNotSeeTableRecords([$conPlan])
            ->resetTableFilters()
            ->filterTable('plan', $plan->id)
            ->assertCanSeeTableRecords([$conPlan])
            ->assertCanNotSeeTableRecords([$sinPlan]);
    }

    public function test_asignar_membresia_y_puntos_desde_la_ficha(): void
    {
        $this->entrar();
        $cliente = Cliente::factory()->for($this->negocio)->create();
        $plan = $this->plan(['precio' => 299]);

        Livewire::test(ViewCliente::class, ['record' => $cliente->id])
            ->callAction('membresia', ['plan_membresia_id' => $plan->id, 'precio' => 249, 'metodo_pago' => 'efectivo'])
            ->assertHasNoActionErrors()
            ->callAction('sumarPuntos', ['puntos' => 40, 'concepto' => 'Bienvenida'])
            ->callAction('canjearPuntos', ['puntos' => 15, 'concepto' => 'Lavado']);

        $membresia = $cliente->fresh()->membresiaActiva;
        $this->assertTrue($membresia->plan->is($plan));
        $this->assertEquals(249, $membresia->precio);
        $this->assertSame(25, $cliente->saldoPuntos());
    }

    public function test_crear_plan_de_membresia(): void
    {
        $this->entrar();

        Livewire::test(CreatePlanMembresia::class)
            ->fillForm([
                'nombre' => 'Flotilla',
                'precio' => 2999,
                'duracion_meses' => 12,
                'descuento_refacciones' => 15,
                'multiplicador_puntos' => '2.0',
                'beneficios' => ['Atención prioritaria'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PlanMembresia::where('nombre', 'Flotilla')->first();
        $this->assertSame($this->negocio->id, $plan->negocio_id);
        $this->assertSame(['Atención prioritaria'], $plan->beneficios);
    }

    public function test_respeta_limite_de_clientes_del_plan(): void
    {
        $negocio = Negocio::factory()->conPlan('basico')->create();
        $negocio->suscripcionActiva->plan->update(['max_clientes' => 2]);
        Cliente::factory()->count(2)->for($negocio)->create();

        $this->assertSame(0, $negocio->disponibles('clientes'));
    }

    public function test_demo_trae_clientes_membresias_y_puntos(): void
    {
        Storage::fake('publico');
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $negocio = Negocio::where('slug', 'el-trailero')->first();
        $this->assertSame(2, $negocio->planesMembresia()->count());
        $this->assertSame(3, $negocio->clientes()->count());
        $this->assertSame(2, $negocio->membresias()->count());
        $this->assertSame(60, $negocio->clientes()->where('email', 'ana@transportesgarcia.test')->first()->saldoPuntos());
    }
}
