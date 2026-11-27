<?php

namespace Tests\Feature;

use App\Enums\EstadoSuscripcion;
use App\Enums\MetodoPago;
use App\Filament\Negocio\Pages\Auth\Registro;
use App\Models\Negocio;
use App\Models\Periodo;
use App\Models\Plan;
use App\Models\User;
use App\Services\SuscripcionService;
use Database\Seeders\CatalogoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

/** Si el servicio de correo falla, nada más debe fallar. */
class CorreoFallaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogoSeeder::class);

        // Servicio de correo que siempre falla (simula Resend caído o sin certificados).
        Mail::extend('roto', fn () => new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new RuntimeException('Servicio de correo caído');
            }

            public function __toString(): string
            {
                return 'roto';
            }
        });
        config(['mail.mailers.roto' => ['transport' => 'roto'], 'mail.default' => 'roto']);
        Log::spy();
    }

    public function test_registro_funciona_aunque_falle_el_correo(): void
    {
        Filament::setCurrentPanel('negocio');

        Livewire::test(Registro::class)
            ->fillForm([
                'nombre_negocio' => 'Refaccionaria Sin Correo',
                'name' => 'Luis',
                'email' => 'luis@refacciones.test',
                'password' => 'secreto-seguro-123',
                'passwordConfirmation' => 'secreto-seguro-123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertNotNull(User::where('email', 'luis@refacciones.test')->first()?->negocio);
        Log::shouldHaveReceived('error')->withArgs(fn ($msg) => str_contains($msg, 'Bienvenida'));
    }

    public function test_pago_activa_aunque_falle_el_correo(): void
    {
        $negocio = Negocio::factory()->create();
        $servicio = app(SuscripcionService::class);
        $s = $servicio->contratar($negocio, Plan::first(), Periodo::first());

        $servicio->registrarPago($s, MetodoPago::Efectivo);

        $this->assertSame(EstadoSuscripcion::Activa, $s->refresh()->estado);
    }
}
