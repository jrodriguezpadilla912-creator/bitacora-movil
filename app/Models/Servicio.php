<?php

namespace App\Models;

use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Servicio del taller que el cliente puede agendar (instalación de frenos, diagnóstico...).
 */
class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use HasFactory;

    protected $table = 'servicios';

    protected $fillable = ['negocio_id', 'nombre', 'descripcion', 'duracion_minutos', 'precio', 'orden', 'activo'];

    protected function casts(): array
    {
        return [
            'duracion_minutos' => 'integer',
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function empleados(): BelongsToMany
    {
        return $this->belongsToMany(Empleado::class, 'empleado_servicio');
    }

    /** Kit del servicio: qué refacciones lleva y cuántas de cada una. */
    public function piezas(): HasMany
    {
        return $this->hasMany(ServicioRefaccion::class);
    }

    public function refacciones(): BelongsToMany
    {
        return $this->belongsToMany(Refaccion::class, 'servicio_refacciones')->withPivot('cantidad');
    }
}
