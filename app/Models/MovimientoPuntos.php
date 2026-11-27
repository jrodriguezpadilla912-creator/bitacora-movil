<?php

namespace App\Models;

use Database\Factories\MovimientoPuntosFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Un renglón de la bitácora de puntos del cliente (ganados o canjeados).
 */
class MovimientoPuntos extends Model
{
    /** @use HasFactory<MovimientoPuntosFactory> */
    use HasFactory;

    protected $table = 'movimientos_puntos';

    protected $fillable = ['negocio_id', 'cliente_id', 'puntos', 'concepto', 'origen_type', 'origen_id', 'user_id'];

    protected function casts(): array
    {
        return ['puntos' => 'integer'];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
