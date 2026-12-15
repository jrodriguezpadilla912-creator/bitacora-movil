<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Pages\Agenda;
use App\Filament\Negocio\Resources\Citas\Pages\CreateCita;
use App\Filament\Negocio\Resources\Citas\Pages\ListCitas;
use App\Filament\Negocio\Resources\Citas\Pages\ViewCita;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Negocio;
use App\Models\PlanMembresia;
use App\Models\Servicio;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\DisponibilidadService;
use App\Services\MembresiaService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Servicio $servicio;

    private Empleado $juan;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Carbon::setTestNow('2026-11-30 07:00'); // lunes; el taller abre de 08:00 a 18:00

        $this->negocio = Negocio::factory()->conPlan('profesional')->create();
        $this->servicio = Servicio::factory()->for($this->negocio)->create(['nombre' => 'Diagnóstico', 'duracion_minutos' => 60]);
        $this->juan = Empleado::factory()->for($this->negocio)->create(['nombre' => 'Juan']);
        $this->juan->servicios()->attach($this->servicio);
        $this->cliente = Cliente::factory()->for($this->negocio)->create();
    }

    private function horas(?Carbon $dia = null, ?Empleado $empleado = null): array
    {
        return app(DisponibilidadService::class)
            ->horarios($this->servicio, $dia ?? today(), $empleado)
            ->map(fn (array $s) => $s['inicio']->format('H:i'))
            ->all();
    }

    private function agendar(string $hora, string $origen = 'panel', ?Empleado $empleado = null): Cita
    {
        return app(AgendaService::class)->agendar($this->cliente, $this->servicio, Carbon::parse("2026-11-30 {$hora}"), $empleado, $origen);
    }

    private function entrar(): void
    {
        $this->actingAs(User::factory()->create(['negocio_id' => $this->negocio->id]));
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($this->negocio);
        Filament::bootCurrentPanel();
    }

    public function test_horarios_dentro_del_horario_de_atencion_y_duracion(): void
    {
        $horas = $this->horas();

        $this->assertSame('08:00', $horas[0]);
        $this->assertSame('17:00', end($horas)); // 17:00 + 60 min = 18:00, cierre
        $this->assertCount(19, $horas);
    }

    public function test_dia_cerrado_no_tiene_horarios(): void
    {
        $this->assertSame([], $this->horas(Carbon::parse('2026-12-06'))); // domingo
    }

    public function test_no_ofrece_horarios_con_menos_de_una_hora_de_anticipacion(): void
    {
        Carbon::setTestNow('2026-11-30 12:10');

        $this->assertSame('13:30', $this->horas()[0]);
    }

    public function test_una_cita_bloquea_el_horario_del_mecanico(): void
    {
        $this->agendar('10:00');

        $horas = $this->horas();
        $this->assertNotContains('09:30', $horas);
        $this->assertNotContains('10:00', $horas);
        $this->assertNotContains('10:30', $horas);
        $this->assertContains('11:00', $horas);
    }

    public function test_con_dos_mecanicos_el_horario_sigue_libre_y_se_reparte(): void
    {
        $pedro = Empleado::factory()->for($this->negocio)->create(['nombre' => 'Pedro']);
        $pedro->servicios()->attach($this->servicio);

        $primera = $this->agendar('10:00');
        $this->assertContains('10:00', $this->horas());

        $segunda = $this->agendar('10:00');
        $this->assertNotSame($primera->empleado_id, $segunda->empleado_id);
        $this->assertNotContains('10:00', $this->horas());
    }

    public function test_no_se_puede_agendar_un_horario_ocupado(): void
    {
        $this->agendar('10:00');

        $this->expectException(InvalidArgumentException::class);
        $this->agendar('10:30');
    }

    public function test_mecanico_que_no_hace_el_servicio_no_recibe_la_cita(): void
    {
        $electrico = Empleado::factory()->for($this->negocio)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->agendar('10:00', empleado: $electrico);
    }

    public function test_desde_la_app_queda_por_confirmar_y_desde_el_panel_confirmada(): void
    {
        $this->assertSame(EstadoCita::Pendiente, $this->agendar('09:00', 'app')->estado);
        $this->assertSame(EstadoCita::Confirmada, $this->agendar('12:00', 'panel')->estado);
    }

    public function test_cancelar_libera_el_horario(): void
    {
        $cita = $this->agendar('10:00');
        app(AgendaService::class)->cancelar($cita, 'El cliente no puede');

        $this->assertContains('10:00', $this->horas());
        $this->assertSame('El cliente no puede', $cita->fresh()->motivo_cancelacion);
    }

    public function test_terminar_registra_visita_y_suma_puntos_con_multiplicador_una_vez(): void
    {
        $this->negocio->update(['puntos_por_visita' => 10]);
        $plan = PlanMembresia::factory()->for($this->negocio)->create(['multiplicador_puntos' => '2.0']);
        app(MembresiaService::class)->asignar($this->cliente, $plan);
        $agenda = app(AgendaService::class);

        $cita = $this->agendar('10:00');
        $agenda->iniciar($cita);
        $agenda->terminar($cita, 'Se cambiaron balatas');

        $this->assertSame(EstadoCita::Terminada, $cita->estado);
        $this->assertSame(20, $cita->puntos_otorgados);
        $this->assertSame(20, $this->cliente->saldoPuntos());
        $this->assertSame(1, $this->cliente->visitas()->count());
        $this->assertTrue($this->cliente->movimientosPuntos()->first()->origen->is($cita));

        $this->expectException(InvalidArgumentException::class);
        $agenda->terminar($cita->fresh());
    }

    public function test_reasignar_mecanico_solo_si_esta_libre(): void
    {
        $pedro = Empleado::factory()->for($this->negocio)->create(['nombre' => 'Pedro']);
        $pedro->servicios()->attach($this->servicio);
        $deJuan = $this->agendar('10:00', empleado: $this->juan);
        $this->agendar('10:00', empleado: $pedro);

        $this->expectException(InvalidArgumentException::class);
        app(AgendaService::class)->reasignar($deJuan, $pedro);
    }

    public function test_pantallas_de_agenda_cargan(): void
    {
        $cita = $this->agendar('10:00');
        $this->entrar();
        $slug = $this->negocio->slug;

        foreach ([
            "/negocio/{$slug}/citas",
            "/negocio/{$slug}/citas/create",
            "/negocio/{$slug}/citas/{$cita->id}",
            "/negocio/{$slug}/agenda",
            "/negocio/{$slug}/agenda?fecha=2026-11-30",
            "/negocio/{$slug}/clientes/{$this->cliente->id}",
        ] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['hoy', 'proximas', 'por_confirmar', 'historial', 'todas'] as $pestana) {
            Livewire::test(ListCitas::class, ['activeTab' => $pestana])->call('loadTable')->assertOk();
        }

        Livewire::test(Agenda::class, ['fecha' => '2026-11-30'])
            ->assertSee('Juan')
            ->assertSee('Diagnóstico');
    }

    public function test_agendar_desde_el_panel_con_horarios_libres(): void
    {
        $this->entrar();

        Livewire::test(CreateCita::class)
            ->fillForm([
                'cliente_id' => $this->cliente->id,
                'servicio_id' => $this->servicio->id,
                'fecha' => '2026-11-30',
            ])
            ->assertFormFieldExists('hora')
            ->fillForm(['hora' => '11:00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $cita = Cita::first();
        $this->assertSame('2026-11-30 11:00', $cita->inicio->format('Y-m-d H:i'));
        $this->assertSame($this->juan->id, $cita->empleado_id);
        $this->assertSame(EstadoCita::Confirmada, $cita->estado);
    }

    public function test_flujo_de_estatus_desde_la_ficha_de_la_cita(): void
    {
        $cita = $this->agendar('10:00', 'app');
        $this->entrar();

        Livewire::test(ViewCita::class, ['record' => $cita->id])
            ->callAction('confirmar')
            ->callAction('iniciar')
            ->callAction('terminar', ['notas_taller' => 'Todo bien'])
            ->assertHasNoActionErrors();

        $cita->refresh();
        $this->assertSame(EstadoCita::Terminada, $cita->estado);
        $this->assertSame('Todo bien', $cita->notas_taller);
        $this->assertSame(10, $this->cliente->saldoPuntos());
    }

    public function test_no_se_ven_citas_de_otro_negocio(): void
    {
        $ajena = Cita::factory()->for(Cliente::factory()->for(Negocio::factory()))->create();
        $this->entrar();

        $this->get("/negocio/{$this->negocio->slug}/citas/{$ajena->id}")->assertNotFound();
    }

    public function test_demo_trae_visitas_y_proximas_citas(): void
    {
        Storage::fake('publico');
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $negocio = Negocio::where('slug', 'el-trailero')->first();
        $this->assertSame(5, $negocio->citas()->where('estado', EstadoCita::Terminada)->count());
        $this->assertSame(3, $negocio->citas()->where('inicio', '>', now())->count());
        $this->assertSame(1, $negocio->citas()->where('estado', EstadoCita::Pendiente)->count());

        // Las refacciones de demostración traen su ilustración.
        $this->assertSame(20, $negocio->refacciones()->whereNotNull('foto_path')->count());
        Storage::disk('publico')->assertExists("refacciones/demo-{$negocio->id}-balata.png");
    }
}
