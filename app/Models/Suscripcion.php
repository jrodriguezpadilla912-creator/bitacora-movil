<?php

namespace App\Models;

use App\Enums\EstadoSuscripcion;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Suscripcion extends Model
{
    protected $table = 'suscripciones';

    protected $fillable = [
        'negocio_id', 'plan_id', 'periodo_id', 'precio', 'moneda', 'estado',
        'fecha_inicio', 'fecha_fin', 'renovacion_automatica', 'cancelada_en', 'stripe_subscription_id', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'estado' => EstadoSuscripcion::class,
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'renovacion_automatica' => 'boolean',
            'cancelada_en' => 'datetime',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    /** Funciona hoy (incluye días de gracia). */
    public function estaVigente(): bool
    {
        return $this->estado === EstadoSuscripcion::Activa
            && $this->fecha_inicio?->lte(today())
            && $this->fechaLimite()?->gte(today());
    }

    /** Ya pasó la fecha de fin pero sigue funcionando por los días de gracia. */
    public function enGracia(): bool
    {
        return $this->estaVigente() && $this->fecha_fin->lt(today());
    }

    /** Último día con acceso a la plataforma (fin + días de gracia). */
    public function fechaLimite(): ?CarbonInterface
    {
        return $this->fecha_fin?->copy()->addDays(config('gestor.dias_gracia'));
    }

    public function diasRestantes(): int
    {
        return $this->estaVigente() ? max(0, (int) today()->diffInDays($this->fecha_fin, false)) : 0;
    }
}
