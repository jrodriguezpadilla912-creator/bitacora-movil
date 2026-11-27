<?php

namespace App\Models;

use Database\Factories\PromocionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Promoción que la refaccionaria envía a sus clientes desde el panel.
 */
class Promocion extends Model
{
    /** @use HasFactory<PromocionFactory> */
    use HasFactory;

    protected $table = 'promociones';

    protected $fillable = ['negocio_id', 'titulo', 'mensaje', 'segmento', 'destinatarios', 'enviados_push', 'user_id'];

    protected function casts(): array
    {
        return ['destinatarios' => 'integer', 'enviados_push' => 'integer'];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(Aviso::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Clientes activos del negocio que reciben la promoción según el segmento elegido.
     *
     * @return Builder<Cliente>
     */
    public static function clientesDelSegmento(Negocio $negocio, string $segmento): Builder
    {
        $query = Cliente::query()->withoutGlobalScopes()->where('negocio_id', $negocio->id)->where('activo', true);

        return match (true) {
            $segmento === 'con_membresia' => $query->whereHas('membresiaActiva'),
            $segmento === 'sin_membresia' => $query->whereDoesntHave('membresiaActiva'),
            str_starts_with($segmento, 'plan:') => $query->whereHas('membresiaActiva', fn ($q) => $q->where('plan_membresia_id', (int) substr($segmento, 5))),
            default => $query,
        };
    }

    public function textoSegmento(): string
    {
        return match (true) {
            $this->segmento === 'con_membresia' => 'Clientes con membresía',
            $this->segmento === 'sin_membresia' => 'Clientes sin membresía',
            str_starts_with($this->segmento, 'plan:') => 'Plan '.(PlanMembresia::find((int) substr($this->segmento, 5))?->nombre ?? '—'),
            default => 'Todos los clientes',
        };
    }
}
