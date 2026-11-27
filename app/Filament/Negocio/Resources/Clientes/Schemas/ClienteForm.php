<?php

namespace App\Filament\Negocio\Resources\Clientes\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class ClienteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del cliente')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')->required()->maxLength(255),
                        TextInput::make('email')
                            ->label('Correo')
                            ->email()
                            ->required()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('negocio_id', Filament::getTenant()->getKey()),
                            )
                            ->validationMessages(['unique' => 'Ya tienes un cliente con este correo.']),
                        TextInput::make('telefono')->label('Teléfono / WhatsApp')->tel()->maxLength(20),
                        TextInput::make('empresa')
                            ->label('Empresa o flotilla')
                            ->placeholder('Ej. Transportes del Norte'),
                        TextInput::make('unidad')
                            ->label('Unidad')
                            ->placeholder('Ej. Kenworth T680 2019 · placas 12-AB-3C')
                            ->columnSpanFull(),
                        Toggle::make('activo')
                            ->label('Puede usar la app')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Acceso a la app')
                    ->description('El cliente también puede crear su propia cuenta desde la app con el código de tu negocio.')
                    ->collapsed(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'edit' ? 'Nueva contraseña (opcional)' : 'Contraseña inicial (opcional)')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                    ]),
                Textarea::make('notas')->columnSpanFull(),
            ]);
    }
}
