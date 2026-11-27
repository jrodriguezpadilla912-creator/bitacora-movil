<?php

namespace Tests\Feature;

use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Filament\Negocio\Pages\Auth\Registro;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\PlanPrecio;
use App\Models\User;
use App\Notifications\Bienvenida;
use App\Notifications\PagoRechazado;
use App\Notifications\RenovacionConfirmada;
use App\Notifications\SuscripcionActivada;
use App\Notifications\SuscripcionTerminada;
use App\Notifications\VenceProximamente;
use App\Services\SuscripcionService;
use Database\Seeders\CatalogoSeeder;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class GraciaYCorreosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);
        Notification::fake();
        config(['cashier.webhook.secret' => null, 'gestor.dias_gracia' => 5]);
        Carbon::setTestNow('2026-11-26');
    }

    private function activa(int $meses = 1, bool $auto = false): array
    {
        $negocio = Negocio::factory()->create(['stripe_id' => 'cus_prueba']);
        $servicio = app(SuscripcionService::class);
        $s = $servicio->contratar($negocio, Plan::first(), Periodo::where('meses', $meses)->first(), $auto);
        $servicio->registrarPago($s, MetodoPago::Transferencia);

        return [$negocio, $s->refresh()];
    }

    /** Suscripción con la que el negocio tiene acceso hoy (null = sin acceso). */
    private function acceso(Negocio $negocio)
    {
        return $negocio->suscripcionActiva()->first();
    }

    public function test_pago_manual_envia_suscripcion_activada(): void
    {
        [$negocio] = $this->activa();

        Notification::assertSentTo($negocio, SuscripcionActivada::class);
    }

    public function test_dias_de_gracia_despues_de_la_fecha_de_fin(): void
    {
        [$negocio, $s] = $this->activa(); // vence 2026-12-25

        Carbon::setTestNow('2026-12-25');
        $this->assertFalse($this->acceso($negocio)->enGracia());

        // 3 días después del vencimiento: sigue funcionando, en gracia
        Carbon::setTestNow('2026-12-28');
        $acceso = $this->acceso($negocio);
        $this->assertTrue($acceso->enGracia());
        $this->assertSame('2026-12-30', $acceso->fechaLimite()->toDateString());
        $this->assertSame(0, $acceso->diasRestantes());

        // El comando diario aún no la vence
        $this->artisan('suscripciones:vencer')->assertSuccessful();
        $this->assertSame(EstadoSuscripcion::Activa, $s->refresh()->estado);

        // Pasada la gracia: se vence y se avisa
        Carbon::setTestNow('2026-12-31');
        $this->assertNull($this->acceso($negocio));
        $this->artisan('suscripciones:vencer')->assertSuccessful();
        $this->assertSame(EstadoSuscripcion::Vencida, $s->refresh()->estado);
        Notification::assertSentTo($negocio, SuscripcionTerminada::class, fn ($n) => ! $n->cancelada);
    }

    public function test_avisos_de_vencimiento_solo_sin_renovacion_automatica(): void
    {
        [$manual] = $this->activa(auto: false);
        [$automatico] = $this->activa(auto: true);

        Carbon::setTestNow('2026-12-18'); // faltan 7 días
        $this->artisan('suscripciones:avisar')->assertSuccessful();
        Carbon::setTestNow('2026-12-24'); // falta 1 día
        $this->artisan('suscripciones:avisar')->assertSuccessful();
        Carbon::setTestNow('2026-12-20'); // otro día: no se envía nada
        $this->artisan('suscripciones:avisar')->assertSuccessful();

        Notification::assertSentToTimes($manual, VenceProximamente::class, 2);
        Notification::assertNotSentTo($automatico, VenceProximamente::class);
    }

    public function test_cancelar_desde_admin_avisa_al_negocio(): void
    {
        [$negocio, $s] = $this->activa();

        app(SuscripcionService::class)->cancelar($s);

        Notification::assertSentTo($negocio, SuscripcionTerminada::class, fn ($n) => $n->cancelada);
    }

    public function test_correos_por_webhooks_de_stripe(): void
    {
        $negocio = Negocio::factory()->create(['stripe_id' => 'cus_prueba']);
        PlanPrecio::first()->update(['stripe_price_id' => 'price_x']);
        $inicio = Carbon::parse('2026-11-26 10:00');

        $factura = fn ($id, $desde) => [
            'id' => $id, 'customer' => 'cus_prueba', 'number' => $id, 'currency' => 'mxn',
            'amount_paid' => 49900, 'amount_due' => 49900,
            'parent' => ['subscription_details' => ['subscription' => 'sub_1']],
            'lines' => ['data' => [[
                'period' => ['start' => $desde->timestamp, 'end' => $desde->copy()->addMonth()->timestamp],
                'pricing' => ['price_details' => ['price' => 'price_x']],
            ]]],
        ];
        $webhook = fn ($tipo, $obj) => $this->postJson('/stripe/webhook', ['id' => uniqid('evt_'), 'type' => $tipo, 'data' => ['object' => $obj]])->assertOk();

        $webhook('invoice.paid', $factura('in_1', $inicio));
        $webhook('invoice.paid', $factura('in_1', $inicio)); // repetido: sin correo extra
        Notification::assertSentToTimes($negocio, SuscripcionActivada::class, 1);

        $renov = $inicio->copy()->addMonth();
        $webhook('invoice.payment_failed', $factura('in_2', $renov));
        $webhook('invoice.payment_failed', $factura('in_2', $renov)); // reintento: sin correo extra
        Notification::assertSentToTimes($negocio, PagoRechazado::class, 1);

        $webhook('invoice.paid', $factura('in_2', $renov)); // el reintento sí pasó
        Notification::assertSentToTimes($negocio, RenovacionConfirmada::class, 1);

        $webhook('customer.subscription.deleted', ['id' => 'sub_1', 'customer' => 'cus_prueba', 'status' => 'canceled']);
        $webhook('customer.subscription.deleted', ['id' => 'sub_1', 'customer' => 'cus_prueba', 'status' => 'canceled']);
        Notification::assertSentToTimes($negocio, SuscripcionTerminada::class, 1);
    }

    public function test_registro_envia_bienvenida(): void
    {
        Filament::setCurrentPanel('negocio');

        Livewire::test(Registro::class)
            ->fillForm([
                'nombre_negocio' => 'Refaccionaria Prueba',
                'name' => 'Ana',
                'email' => 'ana@refacciones.test',
                'password' => 'secreto-seguro-123',
                'passwordConfirmation' => 'secreto-seguro-123',
            ])
            ->call('register');

        Notification::assertSentTo(User::where('email', 'ana@refacciones.test')->first(), Bienvenida::class);
    }

    public function test_recuperar_contrasena_disponible(): void
    {
        $this->get('/negocio/password-reset/request')->assertOk();
        $this->get('/admin/password-reset/request')->assertOk();
    }

    public function test_recuperar_contrasena_envia_el_correo(): void
    {
        $negocio = Negocio::factory()->create();
        $user = User::factory()->create(['negocio_id' => $negocio->id]);
        Filament::setCurrentPanel('negocio');

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $user->email])
            ->call('request');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_los_correos_se_generan_sin_errores(): void
    {
        [$negocio, $s] = $this->activa();
        $user = User::factory()->create(['negocio_id' => $negocio->id]);

        $correos = [
            [new Bienvenida, $user],
            [new SuscripcionActivada($s), $negocio],
            [new RenovacionConfirmada($s, $s->pagos->first()), $negocio],
            [new PagoRechazado($s), $negocio],
            [new VenceProximamente($s, 7), $negocio],
            [new SuscripcionTerminada($s, true), $negocio],
        ];

        foreach ($correos as [$correo, $destino]) {
            $html = (string) $correo->toMail($destino)->render();
            $this->assertStringContainsString('Saludos', $html);
        }
    }
}
