<?php

namespace App\Models;

use Database\Factories\CorteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Corte de evaluación (tabla cortes): número 1 a 4 en el año, como en el boletín.
 * Con el corte cerrado, el docente ya no puede cambiar notas.
 *
 * @property int $id
 * @property int $semestre_id
 * @property int $numero
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property bool $cerrado
 */
class Corte extends Model
{
    /** @use HasFactory<CorteFactory> */
    use HasFactory;

    protected $table = 'cortes';

    public $timestamps = false;

    protected $fillable = ['semestre_id', 'numero', 'fecha_inicio', 'fecha_fin', 'cerrado'];

    protected $attributes = ['cerrado' => false];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'cerrado' => 'boolean',
        ];
    }

    /** @return BelongsTo<Semestre, $this> */
    public function semestre(): BelongsTo
    {
        return $this->belongsTo(Semestre::class, 'semestre_id');
    }

    /** @return HasMany<Evaluacion, $this> */
    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'corte_id');
    }

    /** @return HasMany<AsistenciaCorte, $this> */
    public function asistencias(): HasMany
    {
        return $this->hasMany(AsistenciaCorte::class, 'corte_id');
    }
}
