<?php

namespace App\Filament\Negocio\Resources\Citas\Schemas;

use App\Models\Empleado;
use App\Models\Servicio;
use App\Services\DisponibilidadService;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Agendar una cita desde el panel: cliente → servicio → (mecánico) → día → hora libre.
 */
class CitaForm
{
    public static function configure(Schema $schema): Schema
    {
        $limpiarHora = fn (Set $set) => $set('hora', null);

        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('cliente_id')
                            ->label('Cliente')
                            ->relationship('cliente', 'nombre', fn ($query) => $query->where('activo', true))
                            ->searchable(['nombre', 'email', 'telefono', 'empresa'])
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Select::make('servicio_id')
                            ->label('Servicio')
                            ->options(fn (): array => Filament::getTenant()->servicios()
                                ->where('activo', true)
                                ->orderBy('orden')
                                ->get()
                                ->mapWithKeys(fn (Servicio $s): array => [$s->id => "{$s->nombre} ({$s->duracion_minutos} min)"])
                                ->all())
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                $set('empleado_id', null);
                                $set('hora', null);
                            })
                            ->required(),
                        Select::make('empleado_id')
                            ->label('Mecánico')
                            ->placeholder('El que esté disponible')
                            ->options(fn (Get $get): array => $get('servicio_id')
                                ? Servicio::find($get('servicio_id'))?->empleados()->where('empleados.activo', true)->pluck('nombre', 'empleados.id')->all() ?? []
                                : [])
                            ->live()
                            ->afterStateUpdated($limpiarHora),
                        DatePicker::make('fecha')
                            ->label('Día')
                            ->native(false)
                            ->displayFormat('l d/m/Y')
                            ->minDate(today())
                            ->default(today())
                            ->live()
                            ->afterStateUpdated($limpiarHora)
                            ->required(),
                        Select::make('hora')
                            ->label('Hora')
                            ->options(fn (Get $get): array => static::horasDisponibles($get('servicio_id'), $get('fecha'), $get('empleado_id')))
                            ->placeholder(fn (Get $get): string => $get('servicio_id') && $get('fecha')
                                ? (static::horasDisponibles($get('servicio_id'), $get('fecha'), $get('empleado_id')) ? 'Elige una hora' : 'No hay horarios libres ese día')
                                : 'Primero elige servicio y día')
                            ->required(),
                        Textarea::make('notas_cliente')
                            ->label('¿Qué le pasa a la unidad?')
                            ->placeholder('Ej. Rechinan los frenos al bajar pendientes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<string, string> "08:30" => "08:30 – 10:00 (2 mecánicos libres)"
     */
    public static function horasDisponibles(mixed $servicioId, mixed $fecha, mixed $empleadoId): array
    {
        $servicio = $servicioId ? Servicio::find($servicioId) : null;

        if (! $servicio || ! $fecha) {
            return [];
        }

        $empleado = $empleadoId ? Empleado::find($empleadoId) : null;

        return app(DisponibilidadService::class)
            ->horarios($servicio, Carbon::parse($fecha), $empleado)
            ->mapWithKeys(fn (array $slot): array => [
                $slot['inicio']->format('H:i') => $slot['inicio']->format('H:i').' – '.$slot['fin']->format('H:i')
                    .($empleado ? '' : ' ('.$slot['empleados']->count().' '.($slot['empleados']->count() === 1 ? 'mecánico libre' : 'mecánicos libres').')'),
            ])
            ->all();
    }
}
