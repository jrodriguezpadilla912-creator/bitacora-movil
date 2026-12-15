<?php

namespace App\Models;

use App\Enums\EstadoPieza;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Refacción que necesita una cita, con el precio que tenía al agendar.
 */
class CitaRefaccion extends Model
{
    protected $table = 'cita_refacciones';

    protected $fillable = ['cita_id', 'refaccion_id', 'nombre', 'numero_parte', 'cantidad', 'precio_unitario', 'estado'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario' => 'decimal:2',
            'estado' => EstadoPieza::class,
        ];
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class);
    }

    public function refaccion(): BelongsTo
    {
        return $this->belongsTo(Refaccion::class);
    }

    public function subtotal(): float
    {
        return $this->cantidad * (float) $this->precio_unitario;
    }
}
