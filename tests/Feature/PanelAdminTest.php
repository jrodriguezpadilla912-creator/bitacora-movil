<?php

namespace Tests\Feature;

use App\Enums\MetodoPago;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\User;
use App\Services\SuscripcionService;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_pantallas_del_panel_cargan(): void
    {
        $this->seed(CatalogoSeeder::class);
        $negocio = Negocio::factory()->create();
        $servicio = app(SuscripcionService::class);
        $s = $servicio->contratar($negocio, Plan::first(), Periodo::first());
        $servicio->registrarPago($s, MetodoPago::Efectivo);
        $plan = Plan::first();

        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            '/admin',
            '/admin/negocios', '/admin/negocios/create', "/admin/negocios/{$negocio->id}", "/admin/negocios/{$negocio->id}/edit",
            '/admin/suscripciones', '/admin/suscripciones/create', "/admin/suscripciones/{$s->id}", "/admin/suscripciones/{$s->id}/edit",
            '/admin/pagos', '/admin/pagos/create',
            '/admin/planes', '/admin/planes/create', "/admin/planes/{$plan->id}/edit",
            '/admin/periodos', '/admin/modulos',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_invitado_es_enviado_al_login(): void
    {
        $this->get('/admin/negocios')->assertRedirect('/admin/login');
    }
}
