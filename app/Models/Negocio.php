<?php

namespace App\Models;

use App\Enums\EstadoSuscripcion;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

/**
 * Una refaccionaria registrada en la plataforma (tenant).
 * Todo lo que el negocio administra (servicios, mecánicos, clientes, citas,
 * membresías) cuelga de aquí y queda separado de los demás negocios.
 */
class Negocio extends Model implements HasName
{
    use Billable, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'negocios';

    /** Valores iniciales (los mismos que la base de datos) para que existan antes de recargar el modelo. */
    protected $attributes = [
        'color_primario' => '#F59E0B',
        'color_secundario' => '#1C1917',
        'puntos_por_visita' => 10,
        'activo' => true,
    ];

    protected $fillable = [
        'nombre_negocio', 'slug', 'descripcion', 'logo_path', 'color_primario', 'color_secundario', 'puntos_por_visita',
        'razon_social', 'rfc', 'contacto_nombre', 'email', 'telefono',
        'direccion', 'ciudad', 'estado', 'codigo_postal', 'activo', 'notas',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'puntos_por_visita' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Negocio $negocio) {
            $negocio->slug ??= static::generarSlug($negocio->nombre_negocio);
        });

        static::created(function (Negocio $negocio) {
            $negocio->crearHorarioPredeterminado();
        });
    }

    /** Crea los 7 días de la semana con el horario típico de una refaccionaria. */
    public function crearHorarioPredeterminado(): void
    {
        foreach (Horario::PREDETERMINADO as $dia => $rango) {
            $this->horarios()->firstOrCreate(['dia_semana' => $dia], [
                'abierto' => $rango !== null,
                'abre' => $rango[0] ?? null,
                'cierra' => $rango[1] ?? null,
            ]);
        }
    }

    /** La app de sus clientes funciona solo si el negocio está activo y tiene su plan de la plataforma vigente. */
    public function disponibleEnApp(): bool
    {
        return $this->activo && $this->suscripcionActiva()->exists();
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('publico')->url($this->logo_path) : null;
    }

    public function servicios(): HasMany
    {
        return $this->hasMany(Servicio::class);
    }

    public function refacciones(): HasMany
    {
        return $this->hasMany(Refaccion::class);
    }

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class);
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    public function planesMembresia(): HasMany
    {
        return $this->hasMany(PlanMembresia::class);
    }

    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class);
    }

    public function movimientosPuntos(): HasMany
    {
        return $this->hasMany(MovimientoPuntos::class);
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    public function promociones(): HasMany
    {
        return $this->hasMany(Promocion::class);
    }

    /** El plan vigente de la plataforma incluye esta función (agenda, promociones...). */
    public function tieneModulo(string $clave): bool
    {
        return (bool) $this->suscripcionActiva()->first()?->plan?->modulos()->where('clave', $clave)->exists();
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class)->orderByRaw('(dia_semana + 6) % 7'); // lunes primero
    }

    /**
     * Cuántos registros más de un tipo permite el plan vigente.
     * null = ilimitado; 0 = no puede crear (sin plan o límite alcanzado).
     *
     * @param  'empleados'|'servicios'|'clientes'  $recurso
     */
    public function disponibles(string $recurso): ?int
    {
        $plan = $this->suscripcionActiva()->with('plan')->first()?->plan;

        if (! $plan) {
            return 0;
        }

        $limite = $plan->{"max_{$recurso}"};

        return $limite === null ? null : max(0, $limite - $this->{$recurso}()->count());
    }

    /** Código corto y único a partir del nombre: "Refacciones del Norte" → "refacciones-del-norte". */
    public static function generarSlug(string $nombre): string
    {
        $base = Str::limit(Str::slug($nombre) ?: 'negocio', 50, '');
        $slug = $base;

        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function getFilamentName(): string
    {
        return $this->nombre_negocio;
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    /** La suscripción a la plataforma vigente hoy, incluyendo los días de gracia (si existe). */
    public function suscripcionActiva(): HasOne
    {
        return $this->hasOne(Suscripcion::class)
            ->where('estado', EstadoSuscripcion::Activa)
            ->whereDate('fecha_inicio', '<=', today())
            ->whereDate('fecha_fin', '>=', today()->subDays(config('gestor.dias_gracia')))
            ->latestOfMany('fecha_fin');
    }

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    // Datos que Cashier envía a Stripe.
    public function stripeName(): ?string
    {
        return $this->razon_social ?: $this->nombre_negocio;
    }

    public function stripePhone(): ?string
    {
        return $this->telefono;
    }
}
