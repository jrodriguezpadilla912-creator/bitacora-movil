<?php

namespace App\Models;

use App\Enums\EstadoCita;
use App\Enums\EstadoMembresia;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Cliente final de una refaccionaria (transportista o flotilla).
 * Inicia sesión en la app móvil del negocio; no entra al panel web.
 */
class Cliente extends Authenticatable
{
    /** @use HasFactory<ClienteFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'clientes';

    protected $fillable = ['negocio_id', 'nombre', 'email', 'telefono', 'empresa', 'unidad', 'password', 'activo', 'notas'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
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

    /** Membresía vigente hoy (si tiene). */
    public function membresiaActiva(): HasOne
    {
        return $this->hasOne(Membresia::class)
            ->where('estado', EstadoMembresia::Activa)
            ->whereDate('fecha_inicio', '<=', today())
            ->whereDate('fecha_fin', '>=', today())
            ->latestOfMany('fecha_fin');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    /** Visitas = citas terminadas. */
    public function visitas(): HasMany
    {
        return $this->citas()->where('estado', EstadoCita::Terminada);
    }

    public function movimientosPuntos(): HasMany
    {
        return $this->hasMany(MovimientoPuntos::class);
    }

    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class);
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(Aviso::class);
    }

    public function saldoPuntos(): int
    {
        return (int) $this->movimientosPuntos()->sum('puntos');
    }
}
