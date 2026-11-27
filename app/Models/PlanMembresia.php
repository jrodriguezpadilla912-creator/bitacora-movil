<?php

namespace App\Models;

use Database\Factories\PlanMembresiaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plan de membresía que una refaccionaria vende a sus clientes (ej. "Transportista", "Flotilla").
 * No confundir con Plan: ese es el plan que la refaccionaria paga a la plataforma.
 */
class PlanMembresia extends Model
{
    /** @use HasFactory<PlanMembresiaFactory> */
    use HasFactory;

    protected $table = 'planes_membresia';

    protected $fillable = [
        'negocio_id', 'nombre', 'descripcion', 'precio', 'duracion_meses', 'descuento_refacciones',
        'descuento_servicios', 'multiplicador_puntos', 'beneficios', 'color', 'orden', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'duracion_meses' => 'integer',
            'descuento_refacciones' => 'integer',
            'descuento_servicios' => 'integer',
            'multiplicador_puntos' => 'decimal:1',
            'beneficios' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class);
    }

    public function duracionTexto(): string
    {
        return match (true) {
            $this->duracion_meses === 12 => '1 año',
            $this->duracion_meses === 1 => '1 mes',
            default => "{$this->duracion_meses} meses",
        };
    }
}
