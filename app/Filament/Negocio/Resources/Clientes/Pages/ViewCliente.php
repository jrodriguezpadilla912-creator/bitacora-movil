<?php

namespace App\Filament\Negocio\Resources\Clientes\Pages;

use App\Enums\EstadoMembresia;
use App\Enums\MetodoPago;
use App\Filament\Negocio\Resources\Clientes\ClienteResource;
use App\Models\Cliente;
use App\Models\PlanMembresia;
use App\Services\MembresiaService;
use App\Services\PuntosService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * @property Cliente $record
 */
class ViewCliente extends ViewRecord
{
    protected static string $resource = ClienteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('membresia')
                ->label(fn (): string => $this->record->membresiaActiva ? 'Renovar membresía' : 'Asignar membresía')
                ->icon(Heroicon::OutlinedIdentification)
                ->modalDescription(fn (): ?string => $this->record->membresiaActiva
                    ? "Tiene membresía hasta el {$this->record->membresiaActiva->fecha_fin->format('d/m/Y')}. La renovación empezará el día siguiente, sin perder días."
                    : null)
                ->schema([
                    Select::make('plan_membresia_id')
                        ->label('Plan')
                        ->options(fn (): array => Filament::getTenant()->planesMembresia()
                            ->where('activo', true)
                            ->orderBy('orden')
                            ->get()
                            ->mapWithKeys(fn (PlanMembresia $p): array => [$p->id => "{$p->nombre} · $".number_format($p->precio, 0)." / {$p->duracionTexto()}"])
                            ->all())
                        ->default(fn (): ?int => $this->record->membresiaActiva?->plan_membresia_id)
                        ->live()
                        ->afterStateUpdated(fn (?string $state, Set $set) => $set('precio', PlanMembresia::find($state)?->precio))
                        ->required(),
                    TextInput::make('precio')
                        ->label('Precio cobrado')
                        ->numeric()
                        ->prefix('$')
                        ->default(fn (): ?string => $this->record->membresiaActiva?->plan?->precio)
                        ->helperText('Puedes aplicar un descuento.')
                        ->required(),
                    Select::make('metodo_pago')
                        ->label('Método de pago')
                        ->options(MetodoPago::class)
                        ->required(),
                    TextInput::make('referencia')->label('Referencia / folio'),
                ])
                ->action(function (array $data, MembresiaService $servicio): void {
                    $plan = Filament::getTenant()->planesMembresia()->findOrFail($data['plan_membresia_id']);
                    $metodo = $data['metodo_pago'] instanceof MetodoPago ? $data['metodo_pago'] : MetodoPago::from($data['metodo_pago']);

                    $m = $servicio->asignar($this->record, $plan, $metodo, (float) $data['precio'], $data['referencia'] ?? null);

                    Notification::make()
                        ->title($m->estado === EstadoMembresia::Programada ? 'Renovación programada' : 'Membresía activada')
                        ->body("{$plan->nombre}: del {$m->fecha_inicio->format('d/m/Y')} al {$m->fecha_fin->format('d/m/Y')}.")
                        ->success()
                        ->send();

                    $this->record->unsetRelation('membresiaActiva');
                }),
            ActionGroup::make([
                Action::make('sumarPuntos')
                    ->label('Sumar puntos')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->schema([
                        TextInput::make('puntos')->numeric()->integer()->minValue(1)->required(),
                        TextInput::make('concepto')->default('Ajuste manual')->required()->maxLength(255),
                    ])
                    ->action(function (array $data, PuntosService $puntos): void {
                        $puntos->sumar($this->record, (int) $data['puntos'], $data['concepto'], usuario: auth()->user());
                        Notification::make()->title("Se sumaron {$data['puntos']} puntos.")->success()->send();
                    }),
                Action::make('canjearPuntos')
                    ->label('Canjear puntos')
                    ->icon(Heroicon::OutlinedGift)
                    ->color('warning')
                    ->modalDescription(fn (): string => "Saldo actual: {$this->record->saldoPuntos()} puntos.")
                    ->schema([
                        TextInput::make('puntos')->numeric()->integer()->minValue(1)->required(),
                        TextInput::make('concepto')->label('Por qué se canjean')->placeholder('Ej. Lavado de unidad gratis')->required()->maxLength(255),
                    ])
                    ->action(function (array $data, PuntosService $puntos, Action $action): void {
                        try {
                            $puntos->canjear($this->record, (int) $data['puntos'], $data['concepto'], auth()->user());
                            Notification::make()->title("Se canjearon {$data['puntos']} puntos.")->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                            $action->halt();
                        }
                    }),
            ])
                ->label('Puntos')
                ->icon(Heroicon::OutlinedStar)
                ->button()
                ->color('gray'),
            EditAction::make(),
        ];
    }
}
