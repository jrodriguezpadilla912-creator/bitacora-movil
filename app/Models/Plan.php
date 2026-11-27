<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = [
        'nombre', 'slug', 'descripcion', 'max_empleados', 'max_clientes',
        'max_servicios', 'orden', 'activo', 'stripe_product_id',
    ];

    protected function casts(): array
    {
        return [
            'max_empleados' => 'integer',
            'max_clientes' => 'integer',
            'max_servicios' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function precios(): HasMany
    {
        return $this->hasMany(PlanPrecio::class);
    }

    public function modulos(): BelongsToMany
    {
        return $this->belongsToMany(Modulo::class, 'modulo_plan');
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    public function precioPara(Periodo $periodo): ?PlanPrecio
    {
        return $this->precios()->where('periodo_id', $periodo->id)->where('activo', true)->first();
    }
}
