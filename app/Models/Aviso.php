<?php

namespace App\Models;

use Database\Factories\AvisoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso para un cliente en la bandeja de la app (y por push si tiene celular registrado).
 */
class Aviso extends Model
{
    /** @use HasFactory<AvisoFactory> */
    use HasFactory;

    protected $table = 'avisos';

    protected $fillable = ['negocio_id', 'cliente_id', 'tipo', 'titulo', 'mensaje', 'datos', 'promocion_id', 'leido_en'];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
            'leido_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }
}
