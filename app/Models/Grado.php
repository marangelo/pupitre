<?php

namespace App\Models;

use Database\Factories\GradoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Grado escolar (tabla grados). `orden` sirve para ordenar y promover al grado siguiente.
 *
 * @property int $id
 * @property string $nombre
 * @property int $orden
 */
class Grado extends Model
{
    /** @use HasFactory<GradoFactory> */
    use HasFactory;

    protected $table = 'grados';

    public $timestamps = false;

    protected $fillable = ['nombre', 'orden'];

    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    /** @return HasMany<Seccion, $this> */
    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'grado_id');
    }

    /**
     * Plan de estudio (tabla grado_materias).
     *
     * @return BelongsToMany<Materia, $this>
     */
    public function materias(): BelongsToMany
    {
        return $this->belongsToMany(Materia::class, 'grado_materias', 'grado_id', 'materia_id');
    }

    /** @return HasMany<Tarifa, $this> */
    public function tarifas(): HasMany
    {
        return $this->hasMany(Tarifa::class, 'grado_id');
    }

    /** @return HasMany<ActividadCosto, $this> */
    public function actividadCostos(): HasMany
    {
        return $this->hasMany(ActividadCosto::class, 'grado_id');
    }
}
