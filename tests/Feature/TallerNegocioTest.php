<?php

namespace Tests\Feature;

use App\Filament\Negocio\Pages\PersonalizarNegocio;
use App\Filament\Negocio\Resources\Empleados\Pages\CreateEmpleado;
use App\Filament\Negocio\Resources\Servicios\Pages\CreateServicio;
use App\Filament\Negocio\Resources\Servicios\Pages\ListServicios;
use App\Models\Empleado;
use App\Models\Negocio;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TallerNegocioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
    }

    private function entrarComo(Negocio $negocio): User
    {
        $user = User::factory()->create(['negocio_id' => $negocio->id]);
        $this->actingAs($user);
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($negocio);
        Filament::bootCurrentPanel(); // registra el filtro por negocio, como en una petición real

        return $user;
    }

    public function test_negocio_nuevo_recibe_horario_predeterminado(): void
    {
        $negocio = Negocio::factory()->create();

        $this->assertSame(7, $negocio->horarios()->count());
        $lunes = $negocio->horarios()->where('dia_semana', 1)->first();
        $this->assertTrue($lunes->abierto);
        $this->assertStringStartsWith('08:00', $lunes->abre);
        $this->assertFalse($negocio->horarios()->where('dia_semana', 0)->first()->abierto);
    }

    public function test_pantallas_del_taller_cargan(): void
    {
        $negocio = Negocio::factory()->conPlan()->create();
        $this->entrarComo($negocio);
        $servicio = Servicio::factory()->for($negocio)->create();
        $empleado = Empleado::factory()->for($negocio)->create();

        foreach ([
            "/negocio/{$negocio->slug}/profile",
            "/negocio/{$negocio->slug}/servicios",
            "/negocio/{$negocio->slug}/servicios/create",
            "/negocio/{$negocio->slug}/servicios/{$servicio->id}/edit",
            "/negocio/{$negocio->slug}/mecanicos",
            "/negocio/{$negocio->slug}/mecanicos/create",
            "/negocio/{$negocio->slug}/mecanicos/{$empleado->id}/edit",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_cada_negocio_solo_ve_sus_servicios(): void
    {
        $mio = Negocio::factory()->conPlan()->create();
        $ajeno = Negocio::factory()->conPlan()->create();
        $propio = Servicio::factory()->for($mio)->create(['nombre' => 'Servicio propio']);
        $deOtro = Servicio::factory()->for($ajeno)->create(['nombre' => 'Servicio ajeno']);
        $this->entrarComo($mio);

        Livewire::test(ListServicios::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$propio])
            ->assertCanNotSeeTableRecords([$deOtro]);

        $this->get("/negocio/{$mio->slug}/servicios/{$deOtro->id}/edit")->assertNotFound();
    }

    public function test_crear_servicio_y_mecanico_los_asigna_al_negocio(): void
    {
        $negocio = Negocio::factory()->conPlan()->create();
        $this->entrarComo($negocio);

        Livewire::test(CreateServicio::class)
            ->fillForm(['nombre' => 'Cambio de balatas', 'duracion_minutos' => 90, 'precio' => 850])
            ->call('create')
            ->assertHasNoFormErrors();

        $servicio = Servicio::where('nombre', 'Cambio de balatas')->first();
        $this->assertSame($negocio->id, $servicio->negocio_id);

        Livewire::test(CreateEmpleado::class)
            ->fillForm(['nombre' => 'Juan Pérez', 'puesto' => 'Mecánico', 'servicios' => [$servicio->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $empleado = Empleado::where('nombre', 'Juan Pérez')->first();
        $this->assertSame($negocio->id, $empleado->negocio_id);
        $this->assertTrue($empleado->servicios->contains($servicio));
    }

    public function test_sin_plan_no_puede_agregar_servicios_ni_mecanicos(): void
    {
        $negocio = Negocio::factory()->create();
        $this->entrarComo($negocio);

        $this->get("/negocio/{$negocio->slug}/servicios/create")->assertForbidden();
        $this->get("/negocio/{$negocio->slug}/mecanicos/create")->assertForbidden();
        $this->get("/negocio/{$negocio->slug}/servicios")->assertOk()->assertSee('Necesitas un plan activo');
    }

    public function test_respeta_el_limite_de_mecanicos_del_plan(): void
    {
        $negocio = Negocio::factory()->conPlan('basico')->create(); // máximo 3 empleados
        $this->entrarComo($negocio);
        Empleado::factory()->count(2)->for($negocio)->create();

        $this->assertSame(1, $negocio->disponibles('empleados'));
        $this->get("/negocio/{$negocio->slug}/mecanicos/create")->assertOk();

        Empleado::factory()->for($negocio)->create();

        $this->assertSame(0, $negocio->disponibles('empleados'));
        $this->get("/negocio/{$negocio->slug}/mecanicos/create")->assertForbidden();
    }

    public function test_personalizar_branding_y_horario(): void
    {
        $negocio = Negocio::factory()->conPlan()->create();
        $this->entrarComo($negocio);

        $component = Livewire::test(PersonalizarNegocio::class);
        $horarios = $component->get('data.horarios');
        $claveDomingo = collect($horarios)->search(fn ($h) => $h['dia_semana'] === 0);

        $component
            ->fillForm([
                'nombre_negocio' => 'Refacciones del Norte',
                'color_primario' => '#2563EB',
                'color_secundario' => '#0F172A',
                "horarios.{$claveDomingo}.abierto" => true,
                "horarios.{$claveDomingo}.abre" => '09:00',
                "horarios.{$claveDomingo}.cierra" => '13:00',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $negocio->refresh();
        $this->assertSame('Refacciones del Norte', $negocio->nombre_negocio);
        $this->assertSame('#2563EB', $negocio->color_primario);
        $domingo = $negocio->horarios()->where('dia_semana', 0)->first();
        $this->assertTrue($domingo->abierto);
        $this->assertStringStartsWith('13:00', $domingo->cierra);
    }

    public function test_color_invalido_se_rechaza(): void
    {
        $negocio = Negocio::factory()->conPlan()->create();
        $this->entrarComo($negocio);

        Livewire::test(PersonalizarNegocio::class)
            ->fillForm(['color_primario' => 'rojo'])
            ->call('save')
            ->assertHasFormErrors(['color_primario']);
    }

    public function test_otro_usuario_no_puede_personalizar_mi_negocio(): void
    {
        $mio = Negocio::factory()->create();
        $ajeno = Negocio::factory()->create();
        $this->entrarComo($mio);

        $this->get("/negocio/{$ajeno->slug}/profile")->assertNotFound();
    }

    public function test_seeder_de_demostracion(): void
    {
        Storage::fake('publico');
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class); // se puede correr dos veces sin duplicar

        $negocio = Negocio::where('slug', 'el-trailero')->first();
        $this->assertSame(10, $negocio->servicios()->count());
        $this->assertSame(3, $negocio->empleados()->count());
        $this->assertSame('empresarial', $negocio->suscripcionActiva()->first()->plan->slug);
        $this->assertSame(1, User::where('negocio_id', $negocio->id)->count());
    }
}
