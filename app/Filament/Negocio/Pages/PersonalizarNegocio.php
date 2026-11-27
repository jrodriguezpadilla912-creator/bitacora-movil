<?php

namespace App\Filament\Negocio\Pages;

use App\Models\Horario;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Branding del negocio: nombre comercial, logo, colores, datos de contacto y horario de atención.
 * Es lo que verán sus clientes en la app móvil.
 */
class PersonalizarNegocio extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Personalizar mi negocio';
    }

    public static function canView(Model $tenant): bool
    {
        return auth()->user()?->canAccessTenant($tenant) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->persistTabInQueryString()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Marca')
                        ->icon('heroicon-o-swatch')
                        ->schema([
                            Section::make('Cómo te ven tus clientes')
                                ->description('El logo y los colores se usan en la app de tus clientes y en este panel.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('nombre_negocio')
                                        ->label('Nombre comercial')
                                        ->required()
                                        ->maxLength(255),
                                    TextEntry::make('codigo')
                                        ->label('Código del negocio (para la app)')
                                        ->state(fn ($record): string => $record->slug)
                                        ->fontFamily('mono')
                                        ->copyable(),
                                    Textarea::make('descripcion')
                                        ->label('Descripción corta')
                                        ->placeholder('Ej. Refacciones y taller para tractocamiones desde 1998.')
                                        ->maxLength(500)
                                        ->columnSpanFull(),
                                    FileUpload::make('logo_path')
                                        ->label('Logotipo')
                                        ->disk('publico')
                                        ->directory('logos')
                                        ->visibility('public')
                                        ->image()
                                        ->imageEditor()
                                        ->maxSize(2048)
                                        ->helperText('PNG o JPG, máximo 2 MB. Mejor si es cuadrado.'),
                                    Section::make('Colores')
                                        ->compact()
                                        ->schema([
                                            ColorPicker::make('color_primario')
                                                ->label('Color principal')
                                                ->helperText('Botones y elementos destacados.')
                                                ->regex('/^#[0-9A-Fa-f]{6}$/')
                                                ->required(),
                                            ColorPicker::make('color_secundario')
                                                ->label('Color secundario')
                                                ->helperText('Encabezados y fondos oscuros.')
                                                ->regex('/^#[0-9A-Fa-f]{6}$/')
                                                ->required(),
                                        ]),
                                ]),
                        ]),
                    Tab::make('Puntos')
                        ->icon('heroicon-o-star')
                        ->schema([
                            TextInput::make('puntos_por_visita')
                                ->label('Puntos que gana el cliente por cada visita al taller')
                                ->helperText('Se multiplican según su membresía (por ejemplo, x2 en el plan Flotilla).')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(10000)
                                ->required(),
                        ]),
                    Tab::make('Contacto')
                        ->icon('heroicon-o-map-pin')
                        ->columns(2)
                        ->schema([
                            TextInput::make('telefono')->label('Teléfono / WhatsApp')->tel()->maxLength(20),
                            TextInput::make('email')->label('Correo')->email()->required(),
                            TextInput::make('direccion')->label('Dirección')->columnSpanFull(),
                            TextInput::make('ciudad'),
                            TextInput::make('estado'),
                            TextInput::make('codigo_postal')->label('Código postal')->maxLength(10),
                            TextInput::make('razon_social')->label('Razón social'),
                            TextInput::make('rfc')->label('RFC')->maxLength(13),
                        ]),
                    Tab::make('Horario de atención')
                        ->icon('heroicon-o-clock')
                        ->schema([
                            Repeater::make('horarios')
                                ->hiddenLabel()
                                ->relationship()
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->columns(4)
                                ->itemLabel(fn (array $state): string => Horario::DIAS[$state['dia_semana'] ?? 1] ?? '')
                                ->schema([
                                    Toggle::make('abierto')
                                        ->label('Abierto')
                                        ->inline(false)
                                        ->live(),
                                    TimePicker::make('abre')
                                        ->label('Abre')
                                        ->seconds(false)
                                        ->required(fn (Get $get): bool => (bool) $get('abierto'))
                                        ->visible(fn (Get $get): bool => (bool) $get('abierto')),
                                    TimePicker::make('cierra')
                                        ->label('Cierra')
                                        ->seconds(false)
                                        ->after('abre')
                                        ->required(fn (Get $get): bool => (bool) $get('abierto'))
                                        ->visible(fn (Get $get): bool => (bool) $get('abierto')),
                                ]),
                        ]),
                ]),
        ]);
    }
}
