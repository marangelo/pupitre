<?php

namespace App\Models;

use Database\Factories\ComponenteNotaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parte de la nota de un corte (tabla componentes_nota). Ej.: Acumulativo 70, Examen 30.
 * Se define por año; los porcentajes de un mismo año deben sumar 100 (lo valida la aplicación).
 *
 * @property int $id
 * @property int $periodo_id
 * @property string $nombre
 * @property string $porcentaje
 */
class ComponenteNota extends Model
{
    /** @use HasFactory<ComponenteNotaFactory> */
    use HasFactory;

    protected $table = 'componentes_nota';

    public $timestamps = false;

    protected $fillable = ['periodo_id', 'nombre', 'porcentaje'];

    protected function casts(): array
    {
        return ['porcentaje' => 'decimal:2'];
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return HasMany<Evaluacion, $this> */
    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'componente_id');
    }
}
