<?php

namespace App\Models;

use App\Enums\EstadoMembresia;
use App\Enums\MetodoPago;
use Database\Factories\MembresiaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membresía de un cliente en una refaccionaria, con vigencia.
 */
class Membresia extends Model
{
    /** @use HasFactory<MembresiaFactory> */
    use HasFactory;

    protected $table = 'membresias';

    protected $fillable = [
        'negocio_id', 'cliente_id', 'plan_membresia_id', 'fecha_inicio', 'fecha_fin', 'estado',
        'precio', 'metodo_pago', 'referencia', 'renovacion_de_id', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'estado' => EstadoMembresia::class,
            'precio' => 'decimal:2',
            'metodo_pago' => MetodoPago::class,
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

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanMembresia::class, 'plan_membresia_id');
    }

    public function diasRestantes(): int
    {
        return $this->estado === EstadoMembresia::Activa
            ? max(0, (int) today()->diffInDays($this->fecha_fin, false))
            : 0;
    }
}
