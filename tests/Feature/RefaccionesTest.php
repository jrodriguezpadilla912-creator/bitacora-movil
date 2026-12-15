<?php

namespace Tests\Feature;

use App\Enums\EstadoPieza;
use App\Filament\Negocio\Pages\Agenda;
use App\Filament\Negocio\Resources\Citas\Pages\ViewCita;
use App\Filament\Negocio\Resources\Refacciones\Pages\CreateRefaccion;
use App\Filament\Negocio\Resources\Refacciones\Pages\ListRefacciones;
use App\Filament\Negocio\Resources\Servicios\Pages\EditServicio;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Negocio;
use App\Models\Refaccion;
use App\Models\Servicio;
use App\Models\User;
use App\Services\AgendaService;
use Database\Seeders\CatalogoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Relación refaccionaria ↔ taller: cada servicio lleva su kit de refacciones,
 * la cita las copia y la tienda las aparta de la existencia.
 */
class RefaccionesTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Servicio $servicio;

    private Cliente $cliente;

    private Refaccion $balata;

    private Refaccion $liquido;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-30 07:00'); // lunes

        $this->negocio = Negocio::factory()->conPlan('profesional')->create();
        $this->servicio = Servicio::factory()->for($this->negocio)->create(['nombre' => 'Cambio de balatas', 'duracion_minutos' => 60, 'precio' => 800]);
        Empleado::factory()->for($this->negocio)->create()->servicios()->attach($this->servicio);
        $this->cliente = Cliente::factory()->for($this->negocio)->create();

        $this->balata = Refaccion::factory()->for($this->negocio)->create(['nombre' => 'Balata delantera', 'precio' => 300, 'existencia' => 10]);
        $this->liquido = Refaccion::factory()->for($this->negocio)->create(['nombre' => 'Líquido de frenos', 'precio' => 150, 'existencia' => 5]);
        $this->servicio->piezas()->create(['refaccion_id' => $this->balata->id, 'cantidad' => 4]);
        $this->servicio->piezas()->create(['refaccion_id' => $this->liquido->id, 'cantidad' => 1]);
    }

    private function agendar(string $origen = 'app', array $traeCliente = []): Cita
    {
        return app(AgendaService::class)->agendar(
            $this->cliente, $this->servicio, Carbon::parse('2026-11-30 10:00'),
            origen: $origen, refaccionesQueTraeElCliente: $traeCliente,
        );
    }

    private function entrar(): void
    {
        $this->actingAs(User::factory()->create(['negocio_id' => $this->negocio->id]));
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($this->negocio);
        Filament::bootCurrentPanel();
    }

    public function test_la_app_muestra_las_refacciones_del_servicio_y_su_total(): void
    {
        Sanctum::actingAs($this->cliente);

        $this->getJson('/api/v1/servicios')
            ->assertOk()
            ->assertJsonPath('data.0.total_refacciones', 1350)
            ->assertJsonCount(2, 'data.0.refacciones')
            ->assertJsonPath('data.0.refacciones.0.nombre', 'Balata delantera')
            ->assertJsonPath('data.0.refacciones.0.cantidad', 4)
            ->assertJsonPath('data.0.refacciones.0.subtotal', 1200)
            ->assertJsonPath('data.0.refacciones.0.alcanza', true)
            ->assertJsonMissingPath('data.0.refacciones.0.existencia');
    }

    public function test_agendar_desde_la_app_copia_el_kit_y_respeta_lo_que_trae_el_cliente(): void
    {
        Sanctum::actingAs($this->cliente);

        $respuesta = $this->postJson('/api/v1/citas', [
            'servicio_id' => $this->servicio->id,
            'inicio' => '2026-11-30 10:00',
            'trae_cliente' => [$this->liquido->id],
        ])->assertCreated()
            ->assertJsonCount(2, 'data.refacciones')
            ->assertJsonPath('data.total_refacciones', 1200)
            ->assertJsonPath('data.total_estimado', 2000);

        $cita = Cita::find($respuesta->json('data.id'));
        $this->assertSame(EstadoPieza::PorApartar, $cita->refacciones->firstWhere('refaccion_id', $this->balata->id)->estado);
        $this->assertSame(EstadoPieza::LaTraeCliente, $cita->refacciones->firstWhere('refaccion_id', $this->liquido->id)->estado);

        // Mientras no se confirme, no se toca la existencia; y el precio queda fijo aunque cambie el catálogo.
        $this->assertSame(10, $this->balata->fresh()->existencia);
        $this->balata->update(['precio' => 999]);
        $this->getJson("/api/v1/citas/{$cita->id}")->assertJsonPath('data.refacciones.0.precio_unitario', 300);
    }

    public function test_confirmar_aparta_piezas_y_cancelar_las_regresa(): void
    {
        $cita = $this->agendar();

        app(AgendaService::class)->confirmar($cita);

        $this->assertSame(6, $this->balata->fresh()->existencia);
        $this->assertSame(4, $this->liquido->fresh()->existencia);
        $this->assertTrue($cita->refacciones()->get()->every(fn ($pieza) => $pieza->estado === EstadoPieza::Apartada));

        app(AgendaService::class)->cancelar($cita, 'Ya no viene');

        $this->assertSame(10, $this->balata->fresh()->existencia);
        $this->assertSame(5, $this->liquido->fresh()->existencia);
        $this->assertTrue($cita->refacciones()->get()->every(fn ($pieza) => $pieza->estado === EstadoPieza::Liberada));
    }

    public function test_sin_existencia_queda_sobre_pedido_y_se_aparta_cuando_llega(): void
    {
        $this->balata->update(['existencia' => 2]); // se necesitan 4

        $cita = $this->agendar('panel'); // desde el panel se confirma y aparta de una vez

        $this->assertSame(EstadoPieza::SobrePedido, $cita->refacciones()->where('refaccion_id', $this->balata->id)->first()->estado);
        $this->assertSame(2, $this->balata->fresh()->existencia, 'no se descuenta lo que no alcanza');
        $this->assertSame(4, $this->liquido->fresh()->existencia);

        $this->balata->update(['existencia' => 12]); // llegó el pedido
        $this->entrar();

        Livewire::test(ViewCita::class, ['record' => $cita->id])
            ->assertActionVisible('apartarPiezas')
            ->callAction('apartarPiezas')
            ->assertHasNoActionErrors()
            ->assertActionHidden('apartarPiezas');

        $this->assertSame(8, $this->balata->fresh()->existencia);
        $this->assertSame(EstadoPieza::Apartada, $cita->refacciones()->where('refaccion_id', $this->balata->id)->first()->estado);
    }

    public function test_catalogo_de_la_app_solo_muestra_refacciones_activas_del_negocio(): void
    {
        Refaccion::factory()->for($this->negocio)->create(['nombre' => 'Pieza oculta', 'activo' => false]);
        Refaccion::factory()->agotada()->for($this->negocio)->create(['nombre' => 'Filtro agotado', 'categoria' => 'Filtros']);
        Refaccion::factory()->create(['nombre' => 'Balata de otra tienda']);
        Sanctum::actingAs($this->cliente);

        $this->getJson('/api/v1/refacciones')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissing(['nombre' => 'Pieza oculta'])
            ->assertJsonMissing(['nombre' => 'Balata de otra tienda']);

        $this->getJson('/api/v1/refacciones?buscar=filtro')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.disponible', false)
            ->assertJsonMissingPath('data.0.existencia');
    }

    public function test_panel_catalogo_y_kit_del_servicio(): void
    {
        $this->entrar();

        Livewire::test(CreateRefaccion::class)
            ->fillForm(['nombre' => 'Filtro de aceite', 'numero_parte' => 'LF-9009', 'precio' => 280, 'existencia' => 15])
            ->call('create')
            ->assertHasNoFormErrors();

        $filtro = Refaccion::where('nombre', 'Filtro de aceite')->first();
        $this->assertSame($this->negocio->id, $filtro->negocio_id);

        Livewire::test(ListRefacciones::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$filtro, $this->balata])
            ->assertCanNotSeeTableRecords([Refaccion::factory()->create()]);

        Livewire::test(EditServicio::class, ['record' => $this->servicio->id])
            ->fillForm(['piezas' => [['refaccion_id' => $filtro->id, 'cantidad' => 2]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$filtro->id => 2], $this->servicio->piezas()->pluck('cantidad', 'refaccion_id')->all());
    }

    public function test_foto_de_la_refaccion_se_sube_en_el_panel_y_llega_a_la_app(): void
    {
        Storage::fake('publico');
        $this->entrar();

        Livewire::test(CreateRefaccion::class)
            ->fillForm([
                'nombre' => 'Filtro de aire',
                'precio' => 650,
                'existencia' => 4,
                'foto_path' => UploadedFile::fake()->image('filtro.jpg', 600, 600),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $filtro = Refaccion::where('nombre', 'Filtro de aire')->first();
        $this->assertStringStartsWith('refacciones/', $filtro->foto_path);
        Storage::disk('publico')->assertExists($filtro->foto_path);

        Sanctum::actingAs($this->cliente);
        $this->getJson('/api/v1/refacciones?buscar=aire')
            ->assertJsonPath('data.0.foto_url', Storage::disk('publico')->url($filtro->foto_path));
        $this->getJson('/api/v1/servicios')->assertJsonPath('data.0.refacciones.0.foto_url', null);
    }

    public function test_pantallas_muestran_las_refacciones_de_la_cita(): void
    {
        $cita = $this->agendar('panel');
        $this->entrar();

        $this->get("/negocio/{$this->negocio->slug}/refacciones")->assertOk();
        $this->get("/negocio/{$this->negocio->slug}/citas/{$cita->id}")
            ->assertOk()
            ->assertSee('Refacciones a preparar')
            ->assertSee('Balata delantera')
            ->assertSee('2,150.00');

        Livewire::test(Agenda::class, ['fecha' => '2026-11-30'])->assertSee('2 refacciones');
    }

    public function test_comando_carga_el_catalogo_de_ejemplo_sin_tocar_lo_que_ya_existe(): void
    {
        Storage::fake('publico');
        $propia = Refaccion::factory()->for($this->negocio)->create(['numero_parte' => 'FR-4515', 'precio' => 999, 'existencia' => 1]);

        $this->artisan('catalogo:demo', ['negocio' => $this->negocio->slug])->assertSuccessful();
        $this->artisan('catalogo:demo', ['negocio' => $this->negocio->slug])->assertSuccessful(); // sin duplicar

        // 10 servicios y 19 refacciones nuevas (FR-4515 ya era suya).
        $this->assertSame(11, $this->negocio->servicios()->count());
        $this->assertSame(22, $this->negocio->refacciones()->count());
        $this->assertSame(999, (int) $propia->fresh()->precio);

        $afinacion = $this->negocio->servicios()->where('nombre', 'Afinación diésel')->first();
        $this->assertSame(4, $afinacion->piezas()->count());
        $this->assertTrue($afinacion->empleados()->exists(), 'el servicio nuevo se puede agendar');

        $bateria = $this->negocio->refacciones()->where('numero_parte', 'LT-31P')->first();
        Storage::disk('publico')->assertExists($bateria->foto_path);

        $this->artisan('catalogo:demo', ['negocio' => 'no-existe'])->assertFailed();
    }
}
