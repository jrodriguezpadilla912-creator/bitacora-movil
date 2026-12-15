<?php

namespace App\Models;

use App\Enums\EstadoCita;
use Database\Factories\CitaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Cita en el taller. Cuando se termina, cuenta como visita del cliente y le suma puntos.
 *
 * @property Carbon $inicio
 * @property Carbon $fin
 */
class Cita extends Model
{
    /** @use HasFactory<CitaFactory> */
    use HasFactory;

    protected $table = 'citas';

    protected $fillable = [
        'negocio_id', 'cliente_id', 'servicio_id', 'empleado_id', 'inicio', 'fin', 'estado', 'origen', 'precio',
        'notas_cliente', 'notas_taller', 'puntos_otorgados', 'confirmada_en', 'iniciada_en', 'terminada_en',
        'cancelada_en', 'motivo_cancelacion', 'recordatorio_enviado_en',
    ];

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fin' => 'datetime',
            'estado' => EstadoCita::class,
            'precio' => 'decimal:2',
            'puntos_otorgados' => 'integer',
            'confirmada_en' => 'datetime',
            'iniciada_en' => 'datetime',
            'terminada_en' => 'datetime',
            'cancelada_en' => 'datetime',
            'recordatorio_enviado_en' => 'datetime',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    /** Refacciones que necesita la cita (copiadas del kit del servicio al agendar). */
    public function refacciones(): HasMany
    {
        return $this->hasMany(CitaRefaccion::class);
    }

    /** Lo que cuestan las refacciones que pone la tienda (sin las que trae el cliente). */
    public function totalRefacciones(): float
    {
        return $this->refacciones->filter(fn (CitaRefaccion $pieza): bool => $pieza->estado->seCobra())
            ->sum(fn (CitaRefaccion $pieza): float => $pieza->subtotal());
    }

    public function totalEstimado(): float
    {
        return (float) $this->precio + $this->totalRefacciones();
    }

    /** Citas que ocupan el horario y se traslapan con el rango [inicio, fin). */
    public function scopeTraslapadas(Builder $query, Carbon $inicio, Carbon $fin): Builder
    {
        return $query
            ->whereIn('estado', EstadoCita::ocupanAgenda())
            ->where('inicio', '<', $fin)
            ->where('fin', '>', $inicio);
    }
}
