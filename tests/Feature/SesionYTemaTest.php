<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionYTemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
    }

    public function test_cerrar_sesion_en_el_panel_del_negocio_regresa_al_inicio(): void
    {
        $negocio = Negocio::factory()->conPlan()->create();
        $user = User::factory()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($user)
            ->post('/negocio/logout')
            ->assertRedirect(route('inicio'));

        $this->assertGuest();
    }

    public function test_cerrar_sesion_en_el_panel_de_administracion_regresa_al_inicio(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/logout')
            ->assertRedirect(route('inicio'));

        $this->assertGuest();
    }

    public function test_la_pagina_principal_tiene_selector_de_tema_compartido_con_los_paneles(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('filament:theme:mode', false)
            ->assertSee('data-tema="light"', false)
            ->assertSee('data-tema="dark"', false)
            ->assertSee('data-tema="system"', false);
    }

    public function test_crear_admin_sin_preguntas_genera_contrasena(): void
    {
        $this->artisan('admin:crear', ['--nombre' => 'Ana', '--email' => 'ana@bitacora.test', '--no-interaction' => true])
            ->expectsOutputToContain('Contraseña generada')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'ana@bitacora.test')->first()->es_admin);

        $this->artisan('admin:crear', ['--nombre' => 'Ana', '--email' => 'ana@bitacora.test', '--no-interaction' => true])
            ->assertFailed();
    }

    public function test_boton_mi_cuenta_lleva_a_cada_quien_a_su_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee('href="/admin"', false);

        $negocio = Negocio::factory()->create();
        $this->actingAs(User::factory()->create(['negocio_id' => $negocio->id]))->get('/')->assertSee('href="/negocio"', false);
    }
}
