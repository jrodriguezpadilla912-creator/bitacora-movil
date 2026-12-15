<?php

namespace App\Filament\Negocio\Resources\Citas;

use App\Enums\EstadoCita;
use App\Enums\EstadoPieza;
use App\Models\Cita;
use App\Models\Empleado;
use App\Services\AgendaService;
use App\Services\RefaccionesService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * Acciones del flujo de una cita. Se usan en la tabla, en la ficha de la cita y en el tablero de agenda.
 */
class AccionesCita
{
    /**
     * @return list<Action>
     */
    public static function todas(): array
    {
        return [
            static::confirmar(),
            static::apartarPiezas(),
            static::iniciar(),
            static::terminar(),
            static::reasignar(),
            static::noAsistio(),
            static::cancelar(),
        ];
    }

    public static function confirmar(): Action
    {
        return Action::make('confirmar')
            ->label('Confirmar')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('info')
            ->visible(fn (Cita $record): bool => $record->estado === EstadoCita::Pendiente)
            ->action(static::ejecutar(fn (Cita $c, AgendaService $a) => $a->confirmar($c), 'Cita confirmada'));
    }

    /** Vuelve a intentar apartar las piezas que estaban sobre pedido (por ejemplo, cuando ya llegaron). */
    public static function apartarPiezas(): Action
    {
        return Action::make('apartarPiezas')
            ->label('Apartar piezas')
            ->icon(Heroicon::OutlinedCube)
            ->color('warning')
            ->visible(fn (Cita $record): bool => in_array($record->estado, [EstadoCita::Confirmada, EstadoCita::EnServicio], true)
                && $record->refacciones->contains('estado', EstadoPieza::SobrePedido))
            ->action(function (Cita $record, RefaccionesService $refacciones): void {
                $faltan = $refacciones->apartar($record);
                $record->refresh();

                Notification::make()
                    ->title($faltan === 0 ? 'Todas las piezas quedaron apartadas' : "Siguen {$faltan} piezas sobre pedido")
                    ->status($faltan === 0 ? 'success' : 'warning')
                    ->send();
            });
    }

    public static function iniciar(): Action
    {
        return Action::make('iniciar')
            ->label('Llegó la unidad')
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->color('primary')
            ->visible(fn (Cita $record): bool => in_array($record->estado, [EstadoCita::Pendiente, EstadoCita::Confirmada], true))
            ->action(static::ejecutar(fn (Cita $c, AgendaService $a) => $a->iniciar($c), 'Unidad en servicio'));
    }

    public static function terminar(): Action
    {
        return Action::make('terminar')
            ->label('Terminar servicio')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->modalDescription(fn (Cita $record): string => "Se registrará la visita de {$record->cliente->nombre} y se le sumarán sus puntos.")
            ->schema([
                Textarea::make('notas_taller')
                    ->label('Notas del mecánico (opcional)')
                    ->placeholder('Ej. Se cambiaron balatas del eje trasero. Revisar tambores en 20,000 km.'),
            ])
            ->visible(fn (Cita $record): bool => in_array($record->estado, [EstadoCita::Confirmada, EstadoCita::EnServicio], true))
            ->action(static::ejecutar(
                fn (Cita $c, AgendaService $a, array $data) => $a->terminar($c, $data['notas_taller'] ?? null, auth()->user()),
                fn (Cita $c): string => "Servicio terminado: +{$c->puntos_otorgados} puntos para {$c->cliente->nombre}",
            ));
    }

    public static function reasignar(): Action
    {
        return Action::make('reasignar')
            ->label('Cambiar mecánico')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->schema([
                Select::make('empleado_id')
                    ->label('Mecánico')
                    ->options(fn (Cita $record): array => $record->servicio->empleados()
                        ->where('empleados.activo', true)
                        ->whereKeyNot($record->empleado_id)
                        ->pluck('nombre', 'empleados.id')
                        ->all())
                    ->required(),
            ])
            ->visible(fn (Cita $record): bool => in_array($record->estado, [EstadoCita::Pendiente, EstadoCita::Confirmada], true))
            ->action(static::ejecutar(
                fn (Cita $c, AgendaService $a, array $data) => $a->reasignar($c, Empleado::findOrFail($data['empleado_id'])),
                'Mecánico cambiado',
            ));
    }

    public static function noAsistio(): Action
    {
        return Action::make('noAsistio')
            ->label('No asistió')
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Cita $record): bool => in_array($record->estado, [EstadoCita::Pendiente, EstadoCita::Confirmada], true)
                && $record->inicio->isPast())
            ->action(static::ejecutar(fn (Cita $c, AgendaService $a) => $a->marcarNoAsistio($c), 'Marcada como no asistió'));
    }

    public static function cancelar(): Action
    {
        return Action::make('cancelar')
            ->label('Cancelar cita')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->schema([
                TextInput::make('motivo')->label('Motivo (opcional)')->maxLength(255),
            ])
            ->visible(fn (Cita $record): bool => $record->estado->esCancelable())
            ->action(static::ejecutar(fn (Cita $c, AgendaService $a, array $data) => $a->cancelar($c, $data['motivo'] ?? null), 'Cita cancelada'));
    }

    /**
     * Envuelve la llamada al servicio y muestra el error de negocio como notificación.
     *
     * @param  Closure(Cita, AgendaService, array<string, mixed>): mixed  $accion
     * @param  string|Closure(Cita): string  $exito
     */
    private static function ejecutar(Closure $accion, string|Closure $exito): Closure
    {
        return function (Cita $record, AgendaService $agenda, Action $action, array $data = []) use ($accion, $exito): void {
            try {
                $accion($record, $agenda, $data);
            } catch (InvalidArgumentException $e) {
                Notification::make()->title($e->getMessage())->danger()->send();
                $action->halt();
            }

            $record->refresh();
            Notification::make()->title(is_string($exito) ? $exito : $exito($record))->success()->send();
        };
    }
}
