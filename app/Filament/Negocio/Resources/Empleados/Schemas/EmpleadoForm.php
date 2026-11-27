<?php

namespace App\Filament\Negocio\Resources\Empleados\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class EmpleadoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')->required()->maxLength(255),
                        Select::make('puesto')
                            ->options([
                                'Mecánico' => 'Mecánico',
                                'Eléctrico' => 'Eléctrico automotriz',
                                'Ayudante' => 'Ayudante',
                                'Jefe de taller' => 'Jefe de taller',
                                'Asesor de servicio' => 'Asesor de servicio',
                            ])
                            ->default('Mecánico')
                            ->required(),
                        TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(20),
                        TextInput::make('email')->label('Correo')->email(),
                        FileUpload::make('foto_path')
                            ->label('Foto')
                            ->disk('publico')
                            ->directory('empleados')
                            ->visibility('public')
                            ->image()
                            ->avatar()
                            ->maxSize(2048),
                        Toggle::make('activo')
                            ->label('Recibe citas')
                            ->helperText('Desactívalo si está de vacaciones o ya no trabaja aquí.')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Servicios que realiza')
                    ->description('Solo se le asignarán citas de estos servicios.')
                    ->schema([
                        CheckboxList::make('servicios')
                            ->hiddenLabel()
                            ->relationship(
                                'servicios',
                                'nombre',
                                fn (Builder $query) => $query->whereBelongsTo(Filament::getTenant())->orderBy('orden'),
                            )
                            ->columns(2)
                            ->bulkToggleable()
                            ->noSearchResultsMessage('Primero agrega servicios en "Servicios".'),
                    ]),
            ]);
    }
}
