<?php

namespace App\Models;

use Database\Factories\DispositivoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Celular de un cliente que puede recibir notificaciones push (token de Expo).
 */
class Dispositivo extends Model
{
    /** @use HasFactory<DispositivoFactory> */
    use HasFactory;

    protected $table = 'dispositivos';

    protected $fillable = ['cliente_id', 'token', 'plataforma', 'ultimo_uso'];

    protected function casts(): array
    {
        return ['ultimo_uso' => 'datetime'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}
