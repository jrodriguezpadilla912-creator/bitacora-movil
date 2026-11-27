<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crea el administrador de la plataforma.
 *
 *  En tu computadora:  php artisan admin:crear                       (pregunta todo)
 *  En la nube:         php artisan admin:crear --nombre="Ana" --email=ana@dominio.com
 *                      (genera una contraseña segura y la muestra UNA sola vez)
 */
#[Signature('admin:crear {--nombre= : Nombre del administrador} {--email= : Correo del administrador}')]
#[Description('Crea un usuario administrador de Bitácora Móvil')]
class CrearAdmin extends Command
{
    public function handle(): int
    {
        $interactivo = $this->input->isInteractive();

        $nombre = $this->option('nombre') ?: ($interactivo ? text('Nombre', required: true) : null);
        $email = $this->option('email') ?: ($interactivo ? text('Correo', required: true) : null);

        $validacion = Validator::make(
            ['nombre' => $nombre, 'email' => $email],
            ['nombre' => 'required|string|max:255', 'email' => 'required|email|unique:users,email'],
        );

        if ($validacion->fails()) {
            $this->error($validacion->errors()->first());

            return self::FAILURE;
        }

        $generada = ! $interactivo;
        $password = $generada
            ? Str::password(16, symbols: false)
            : password('Contraseña (mínimo 8 caracteres)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'Debe tener al menos 8 caracteres.' : null);

        $user = User::create(['name' => $nombre, 'email' => $email, 'password' => $password]);
        $user->forceFill(['es_admin' => true, 'email_verified_at' => now()])->save();

        $this->info('Administrador creado. Entra en '.url('/admin'));

        if ($generada) {
            $this->warn("Contraseña generada (cópiala ahora, no se vuelve a mostrar): {$password}");
            $this->line('Puedes cambiarla después desde tu perfil en el panel.');
        }

        return self::SUCCESS;
    }
}
