<?php

namespace App\Models;

use Database\Factories\SeccionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sección de un grado en un periodo (tabla secciones). Ej.: Primero A de 2027.
 *
 * @property int $id
 * @property int $grado_id
 * @property int $periodo_id
 * @property string $nombre
 * @property int $cupo_maximo
 */
class Seccion extends Model
{
    /** @use HasFactory<SeccionFactory> */
    use HasFactory;

    protected $table = 'secciones';

    public $timestamps = false;

    protected $fillable = ['grado_id', 'periodo_id', 'nombre', 'cupo_maximo'];

    protected function casts(): array
    {
        return ['cupo_maximo' => 'integer'];
    }

    /** @return BelongsTo<Grado, $this> */
    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return HasMany<Matricula, $this> */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'seccion_id');
    }

    /** Historial de docentes por materia (ver Asignacion::vigentes). @return HasMany<Asignacion, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'seccion_id');
    }

    /** Historial de docentes guía (ver SeccionGuia::vigentes). @return HasMany<SeccionGuia, $this> */
    public function guias(): HasMany
    {
        return $this->hasMany(SeccionGuia::class, 'seccion_id');
    }

    /** @return HasMany<Evaluacion, $this> */
    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'seccion_id');
    }

    /** @return HasMany<ActividadCosto, $this> */
    public function actividadCostos(): HasMany
    {
        return $this->hasMany(ActividadCosto::class, 'seccion_id');
    }
}
