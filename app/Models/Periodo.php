<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periodo extends Model
{
    protected $table = 'periodos';

    protected $fillable = ['nombre', 'meses', 'activo'];

    protected function casts(): array
    {
        return ['meses' => 'integer', 'activo' => 'boolean'];
    }

    public function precios(): HasMany
    {
        return $this->hasMany(PlanPrecio::class);
    }
}
