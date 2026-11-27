<?php

namespace App\Filament\Negocio\Pages\Auth;

use App\Models\Negocio;
use App\Models\User;
use App\Notifications\Bienvenida;
use App\Support\Correo;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/**
 * Registro de una refaccionaria: crea el negocio (Negocio) y su primer usuario.
 */
class Registro extends Register
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre_negocio')
                ->label('Nombre de la refaccionaria')
                ->required()
                ->maxLength(255),
            $this->getNameFormComponent()->label('Tu nombre'),
            $this->getEmailFormComponent()
                ->label('Correo')
                ->unique(Negocio::class, 'email'),
            TextInput::make('telefono')
                ->label('Teléfono / WhatsApp')
                ->tel()
                ->maxLength(20),
            $this->getPasswordFormComponent()->label('Contraseña'),
            $this->getPasswordConfirmationFormComponent()->label('Confirmar contraseña'),
        ]);
    }

    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $negocio = Negocio::create([
            'nombre_negocio' => $data['nombre_negocio'],
            'contacto_nombre' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? null,
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'negocio_id' => $negocio->id,
        ]);

        DB::afterCommit(fn () => Correo::enviar($user, new Bienvenida));

        return $user;
    }
}
