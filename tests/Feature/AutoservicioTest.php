<?php

namespace Tests\Feature;

use App\Enums\EstadoPago;
use App\Enums\EstadoSuscripcion;
use App\Filament\Negocio\Pages\Auth\Registro;
use App\Filament\Negocio\Pages\Planes;
use App\Models\Negocio;
use App\Models\Pago;
use App\Models\PlanPrecio;
use App\Models\Suscripcion;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AutoservicioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        config(['cashier.webhook.secret' => null]); // en pruebas no se valida la firma
    }

    private function negocioConUsuario(): User
    {
        $negocio = Negocio::factory()->create(['stripe_id' => 'cus_prueba']);

        return User::factory()->create(['negocio_id' => $negocio->id]);
    }

    /** Factura de Stripe con la forma de la API actual (invoice.parent.subscription_details). */
    private function factura(string $id, string $priceId, Carbon $inicio, Carbon $fin, int $centavos = 489900): array
    {
        return [
            'id' => $id,
            'object' => 'invoice',
            'customer' => 'cus_prueba',
            'number' => 'F-'.$id,
            'currency' => 'mxn',
            'amount_paid' => $centavos,
            'amount_due' => $centavos,
            'status_transitions' => ['paid_at' => $inicio->timestamp],
            'parent' => ['subscription_details' => ['subscription' => 'sub_123']],
            'lines' => ['data' => [[
                'period' => ['start' => $inicio->timestamp, 'end' => $fin->timestamp],
                'pricing' => ['price_details' => ['price' => $priceId]],
                'parent' => ['subscription_item_details' => ['proration' => false]],
            ]]],
        ];
    }

    private function webhook(string $tipo, array $objeto)
    {
        return $this->postJson('/stripe/webhook', ['id' => 'evt_'.uniqid(), 'type' => $tipo, 'data' => ['object' => $objeto]]);
    }

    public function test_registro_crea_negocio_y_usuario(): void
    {
        Filament::setCurrentPanel('negocio');

        Livewire::test(Registro::class)
            ->fillForm([
                'nombre_negocio' => 'Refacciones Diésel del Norte',
                'name' => 'Juan Pérez',
                'email' => 'juan@refacciones.test',
                'telefono' => '8112345678',
                'password' => 'secreto-seguro-123',
                'passwordConfirmation' => 'secreto-seguro-123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'juan@refacciones.test')->first();
        $this->assertNotNull($user->negocio);
        $this->assertSame('Refacciones Diésel del Norte', $user->negocio->nombre_negocio);
        $this->assertFalse($user->es_admin);
        $this->assertSame('refacciones-diesel-del-norte', $user->negocio->slug);
    }

    public function test_cada_usuario_solo_entra_a_su_panel(): void
    {
        $negocioUser = $this->negocioConUsuario();
        $slug = $negocioUser->negocio->slug;
        $admin = User::factory()->admin()->create();

        $this->actingAs($negocioUser)->get('/negocio')->assertRedirect();
        $this->actingAs($negocioUser)->get("/negocio/{$slug}/mi-suscripcion")->assertOk()->assertSee($slug);
        $this->actingAs($negocioUser)->get("/negocio/{$slug}/planes")->assertOk();
        $this->actingAs($negocioUser)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get("/negocio/{$slug}/mi-suscripcion")->assertForbidden();
    }

    public function test_un_negocio_no_puede_entrar_al_panel_de_otro(): void
    {
        $uno = $this->negocioConUsuario();
        $otro = Negocio::factory()->create();

        $this->actingAs($uno)->get("/negocio/{$otro->slug}/mi-suscripcion")->assertNotFound();
        $this->actingAs($uno)->get("/negocio/{$otro->slug}/portal-pagos")->assertForbidden();
    }

    public function test_pagina_publica_muestra_planes(): void
    {
        $this->get('/?meses=6')
            ->assertOk()
            ->assertSee('Básico')
            ->assertSee('Profesional')
            ->assertSee('$4,899');
    }

    public function test_contratar_plan_sin_precio_en_stripe_avisa(): void
    {
        $user = $this->negocioConUsuario();
        $this->actingAs($user);
        Filament::setCurrentPanel('negocio');
        Filament::setTenant($user->negocio);

        Livewire::test(Planes::class)
            ->call('contratar', PlanPrecio::first()->id)
            ->assertNotified('Este plan aún no está disponible para pago en línea.');
    }

    public function test_webhook_factura_pagada_activa_y_renueva(): void
    {
        $user = $this->negocioConUsuario();
        $precio = PlanPrecio::whereHas('plan', fn ($q) => $q->where('slug', 'profesional'))
            ->whereHas('periodo', fn ($q) => $q->where('meses', 6))->first();
        $precio->update(['stripe_price_id' => 'price_pro_6']);

        $inicio = Carbon::parse('2026-11-26 10:00', config('app.timezone'));

        // Alta
        $this->webhook('invoice.paid', $this->factura('in_1', 'price_pro_6', $inicio, $inicio->copy()->addMonths(6)))->assertOk();

        $s = Suscripcion::where('stripe_subscription_id', 'sub_123')->first();
        $this->assertSame(EstadoSuscripcion::Activa, $s->estado);
        $this->assertSame($user->negocio_id, $s->negocio_id);
        $this->assertSame('2026-11-26', $s->fecha_inicio->toDateString());
        $this->assertSame('2027-05-26', $s->fecha_fin->toDateString());
        $this->assertEquals(4899, Pago::first()->monto);

        // El mismo evento repetido no duplica el pago
        $this->webhook('invoice.paid', $this->factura('in_1', 'price_pro_6', $inicio, $inicio->copy()->addMonths(6)))->assertOk();
        $this->assertSame(1, Pago::count());

        // Renovación: misma suscripción, se extiende la fecha de fin
        $renov = $inicio->copy()->addMonths(6);
        $this->webhook('invoice.paid', $this->factura('in_2', 'price_pro_6', $renov, $renov->copy()->addMonths(6)))->assertOk();

        $s->refresh();
        $this->assertSame(1, Suscripcion::count());
        $this->assertSame('2026-11-26', $s->fecha_inicio->toDateString());
        $this->assertSame('2027-11-26', $s->fecha_fin->toDateString());
        $this->assertSame(2, $s->pagos()->count());

        // El negocio queda con su plan vigente
        Carbon::setTestNow('2026-12-01');
        $this->assertSame('profesional', $user->negocio->suscripcionActiva()->first()->plan->slug);
    }

    public function test_webhook_cobro_fallido_y_cancelacion(): void
    {
        $this->negocioConUsuario();
        PlanPrecio::first()->update(['stripe_price_id' => 'price_x']);
        $inicio = Carbon::parse('2026-11-26', config('app.timezone'));
        $this->webhook('invoice.paid', $this->factura('in_1', 'price_x', $inicio, $inicio->copy()->addMonth()));

        $this->webhook('invoice.payment_failed', $this->factura('in_2', 'price_x', $inicio->copy()->addMonth(), $inicio->copy()->addMonths(2)))->assertOk();
        $this->assertSame(EstadoPago::Rechazado, Pago::where('stripe_invoice_id', 'in_2')->first()->estado);

        $this->webhook('customer.subscription.updated', ['id' => 'sub_123', 'customer' => 'cus_prueba', 'status' => 'active', 'cancel_at_period_end' => true, 'metadata' => ['type' => 'default'], 'items' => ['data' => [['id' => 'si_1', 'quantity' => 1, 'price' => ['id' => 'price_x', 'product' => 'prod_x']]]]])->assertOk();
        $this->assertFalse(Suscripcion::first()->renovacion_automatica);

        $this->webhook('customer.subscription.deleted', ['id' => 'sub_123', 'customer' => 'cus_prueba', 'status' => 'canceled'])->assertOk();
        $this->assertSame(EstadoSuscripcion::Cancelada, Suscripcion::first()->estado);
    }
}
