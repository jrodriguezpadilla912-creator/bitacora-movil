<?php

namespace App\Filament\Negocio\Pages;

use App\Enums\EstadoCita;
use App\Filament\Negocio\Resources\Citas\CitaResource;
use App\Models\Cita;
use App\Models\Empleado;
use App\Models\Horario;
use App\Models\Negocio;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Tablero del día: una columna por mecánico con sus citas en orden de hora.
 */
class Agenda extends Page
{
    protected string $view = 'filament.negocio.pages.agenda';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Agenda del día';

    protected static ?string $title = 'Agenda del taller';

    protected static string|UnitEnum|null $navigationGroup = 'Taller';

    protected static ?int $navigationSort = 0;

    #[Url]
    public ?string $fecha = null;

    public function mount(): void
    {
        $this->fecha ??= today()->toDateString();
    }

    public function getSubheading(): string
    {
        $dia = $this->dia();
        $horario = $this->negocio()->horarios()->where('dia_semana', $dia->dayOfWeek)->first();

        $atencion = $horario?->abierto
            ? 'Abierto de '.substr($horario->abre, 0, 5).' a '.substr($horario->cierra, 0, 5)
            : 'Cerrado';

        return ucfirst($dia->translatedFormat('l j \\d\\e F \\d\\e Y'))." · {$atencion}";
    }

    public function cambiarDia(int $dias): void
    {
        $this->fecha = $this->dia()->addDays($dias)->toDateString();
        unset($this->columnas);
    }

    public function irAHoy(): void
    {
        $this->fecha = today()->toDateString();
        unset($this->columnas);
    }

    /**
     * Columnas del tablero: cada mecánico activo con sus citas del día (y "Sin asignar" si hay).
     *
     * @return Collection<int, array{titulo: string, subtitulo: ?string, citas: Collection<int, Cita>}>
     */
    #[Computed]
    public function columnas(): Collection
    {
        $citas = $this->negocio()->citas()
            ->with(['cliente', 'servicio', 'refacciones'])
            ->whereDate('inicio', $this->dia())
            ->whereNotIn('estado', [EstadoCita::Cancelada])
            ->orderBy('inicio')
            ->get()
            ->groupBy(fn (Cita $c) => $c->empleado_id ?? 0);

        $columnas = $this->negocio()->empleados()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn (Empleado $e): array => [
                'titulo' => $e->nombre,
                'subtitulo' => $e->puesto,
                'citas' => $citas[$e->id] ?? collect(),
            ]);

        if (isset($citas[0])) {
            $columnas->push(['titulo' => 'Sin asignar', 'subtitulo' => null, 'citas' => $citas[0]]);
        }

        return $columnas;
    }

    public function urlCita(Cita $cita): string
    {
        return CitaResource::getUrl('view', ['record' => $cita]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('anterior')->label('Día anterior')->icon(Heroicon::OutlinedChevronLeft)->color('gray')->action(fn () => $this->cambiarDia(-1)),
            Action::make('hoy')->label('Hoy')->color('gray')->action(fn () => $this->irAHoy()),
            Action::make('siguiente')->label('Día siguiente')->icon(Heroicon::OutlinedChevronRight)->iconPosition('after')->color('gray')->action(fn () => $this->cambiarDia(1)),
            Action::make('agendar')->label('Agendar cita')->icon(Heroicon::OutlinedPlus)->url(fn (): string => CitaResource::getUrl('create')),
        ];
    }

    private function dia(): Carbon
    {
        return Carbon::parse($this->fecha ?? today())->startOfDay();
    }

    private function negocio(): Negocio
    {
        return Filament::getTenant();
    }

    /** Para la vista: nombre del día de la semana. */
    public function nombreDia(): string
    {
        return Horario::DIAS[$this->dia()->dayOfWeek];
    }
}
