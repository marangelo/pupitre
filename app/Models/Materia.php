<?php

namespace App\Models;

use Database\Factories\MateriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Materia o clase (tabla materias). Su nota cualitativa sale de la escala asignada.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property int $escala_id
 * @property int $orden_boletin
 */
class Materia extends Model
{
    /** @use HasFactory<MateriaFactory> */
    use HasFactory;

    protected $table = 'materias';

    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'escala_id', 'orden_boletin'];

    protected function casts(): array
    {
        return ['orden_boletin' => 'integer'];
    }

    /** @return BelongsTo<Escala, $this> */
    public function escala(): BelongsTo
    {
        return $this->belongsTo(Escala::class, 'escala_id');
    }

    /**
     * Grados que llevan esta materia (tabla grado_materias).
     *
     * @return BelongsToMany<Grado, $this>
     */
    public function grados(): BelongsToMany
    {
        return $this->belongsToMany(Grado::class, 'grado_materias', 'materia_id', 'grado_id');
    }

    /** @return HasMany<Asignacion, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'materia_id');
    }

    /** @return HasMany<Evaluacion, $this> */
    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'materia_id');
    }
}
