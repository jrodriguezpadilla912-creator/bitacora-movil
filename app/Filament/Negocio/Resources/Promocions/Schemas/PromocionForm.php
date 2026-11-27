<?php

namespace App\Filament\Negocio\Resources\Promocions\Schemas;

use App\Models\Promocion;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PromocionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Mensaje')
                    ->description('Llega como notificación al celular de tus clientes y queda en su bandeja de avisos.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('titulo')
                            ->label('Título')
                            ->placeholder('Ej. 20% en balatas esta semana')
                            ->required()
                            ->maxLength(80),
                        Textarea::make('mensaje')
                            ->placeholder('Ej. Presenta esta notificación en el mostrador. Válido hasta el sábado.')
                            ->required()
                            ->maxLength(300)
                            ->rows(3),
                        Select::make('segmento')
                            ->label('¿A quién se le envía?')
                            ->options(fn (): array => static::segmentos())
                            ->default('todos')
                            ->live()
                            ->required(),
                        TextEntry::make('alcance')
                            ->label('Lo recibirán')
                            ->state(fn (Get $get): string => Promocion::clientesDelSegmento(Filament::getTenant(), $get('segmento') ?? 'todos')->count().' clientes'),
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function segmentos(): array
    {
        $planes = Filament::getTenant()->planesMembresia()->where('activo', true)->orderBy('orden')->get()
            ->mapWithKeys(fn ($p): array => ["plan:{$p->id}" => "Solo plan {$p->nombre}"])
            ->all();

        return [
            'todos' => 'Todos mis clientes',
            'con_membresia' => 'Clientes con membresía',
            'sin_membresia' => 'Clientes sin membresía (para invitarlos)',
        ] + $planes;
    }
}
