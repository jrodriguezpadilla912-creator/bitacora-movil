<?php

namespace App\Models;

use Database\Factories\RefaccionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Refacción que vende la tienda (balatas, filtros, aceite...). Los servicios del taller
 * la usan y las citas la apartan de la existencia.
 */
class Refaccion extends Model
{
    /** @use HasFactory<RefaccionFactory> */
    use HasFactory;

    protected $table = 'refacciones';

    protected $fillable = [
        'negocio_id', 'nombre', 'numero_parte', 'marca', 'categoria', 'descripcion', 'foto_path', 'precio', 'existencia', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'existencia' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    /** Servicios que usan esta refacción. */
    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'servicio_refacciones')->withPivot('cantidad');
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_path ? Storage::disk('publico')->url($this->foto_path) : null;
    }

    public function alcanzaPara(int $cantidad): bool
    {
        return $this->existencia >= $cantidad;
    }
}
