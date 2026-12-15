<?php

namespace App\Filament\Negocio\Resources\Refacciones\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RefaccionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre de la refacción')
                            ->placeholder('Ej. Balata delantera')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('activo')
                            ->label('Visible en el catálogo')
                            ->default(true)
                            ->inline(false),
                        TextInput::make('numero_parte')
                            ->label('Número de parte')
                            ->placeholder('Ej. FR-4515')
                            ->maxLength(100),
                        TextInput::make('marca')
                            ->placeholder('Ej. Fras-le')
                            ->maxLength(100),
                        TextInput::make('categoria')
                            ->label('Categoría')
                            ->placeholder('Ej. Frenos')
                            ->datalist(['Frenos', 'Filtros', 'Lubricantes', 'Suspensión', 'Motor', 'Clutch', 'Eléctrico'])
                            ->maxLength(100),
                        TextInput::make('precio')
                            ->label('Precio de venta')
                            ->numeric()
                            ->prefix('$')
                            ->suffix('MXN')
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('existencia')
                            ->label('Existencia (piezas en tienda)')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Baja sola cuando se confirma una cita que usa esta pieza.')
                            ->required(),
                        FileUpload::make('foto_path')
                            ->label('Foto')
                            ->disk('publico')
                            ->directory('refacciones')
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(2048)
                            ->helperText('Se muestra en el catálogo de la app. JPG o PNG de hasta 2 MB.')
                            ->columnSpanFull(),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->placeholder('Para qué unidades sirve, medidas, etc.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
