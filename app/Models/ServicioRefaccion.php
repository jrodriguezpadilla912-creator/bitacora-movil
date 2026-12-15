<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una pieza del kit de un servicio: qué refacción usa y cuántas.
 */
class ServicioRefaccion extends Model
{
    protected $table = 'servicio_refacciones';

    public $timestamps = false;

    protected $fillable = ['servicio_id', 'refaccion_id', 'cantidad'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer'];
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function refaccion(): BelongsTo
    {
        return $this->belongsTo(Refaccion::class);
    }
}
