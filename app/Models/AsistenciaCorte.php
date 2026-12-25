<?php

namespace App\Models;

use Database\Factories\AsistenciaCorteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Totales de asistencia de una matrícula en un corte (tabla asistencias_corte).
 * Los ingresa el docente guía a partir de su control físico.
 *
 * @property int $id
 * @property int $matricula_id
 * @property int $corte_id
 * @property string $porcentaje_asistencia
 * @property string $porcentaje_puntualidad
 * @property int $inasistencias
 * @property int $registrado_por
 */
class AsistenciaCorte extends Model
{
    /** @use HasFactory<AsistenciaCorteFactory> */
    use HasFactory;

    protected $table = 'asistencias_corte';

    public $timestamps = false;

    protected $fillable = ['matricula_id', 'corte_id', 'porcentaje_asistencia', 'porcentaje_puntualidad', 'inasistencias', 'registrado_por'];

    protected $attributes = ['inasistencias' => 0];

    protected function casts(): array
    {
        return [
            'porcentaje_asistencia' => 'decimal:2',
            'porcentaje_puntualidad' => 'decimal:2',
            'inasistencias' => 'integer',
        ];
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    /** @return BelongsTo<Corte, $this> */
    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class, 'corte_id');
    }

    /** Usuario que la ingresó (registrado_por). @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }
}
