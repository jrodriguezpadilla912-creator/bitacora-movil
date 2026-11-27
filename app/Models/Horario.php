<?php

namespace App\Models;

use Database\Factories\HorarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Horario de atención del negocio para un día de la semana.
 */
class Horario extends Model
{
    /** @use HasFactory<HorarioFactory> */
    use HasFactory;

    /** Nombres de los días según Carbon (0 = domingo). */
    public const DIAS = [
        0 => 'Domingo',
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    /** Horario con el que arranca un negocio nuevo: lunes a viernes 8-18, sábado 8-14, domingo cerrado. */
    public const PREDETERMINADO = [
        1 => ['08:00', '18:00'],
        2 => ['08:00', '18:00'],
        3 => ['08:00', '18:00'],
        4 => ['08:00', '18:00'],
        5 => ['08:00', '18:00'],
        6 => ['08:00', '14:00'],
        0 => null,
    ];

    protected $table = 'horarios';

    protected $fillable = ['negocio_id', 'dia_semana', 'abierto', 'abre', 'cierra'];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'abierto' => 'boolean',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function nombreDia(): string
    {
        return self::DIAS[$this->dia_semana];
    }
}
