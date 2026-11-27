<?php

namespace App\Models;

use Database\Factories\EmpleadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Mecánico o personal del taller al que se le asignan citas.
 */
class Empleado extends Model
{
    /** @use HasFactory<EmpleadoFactory> */
    use HasFactory;

    protected $table = 'empleados';

    protected $fillable = ['negocio_id', 'nombre', 'puesto', 'telefono', 'email', 'foto_path', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'empleado_servicio');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_path ? Storage::disk('publico')->url($this->foto_path) : null;
    }
}
