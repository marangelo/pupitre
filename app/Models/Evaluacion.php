<?php

namespace App\Models;

use Database\Factories\EvaluacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tarea, asignación o examen que crea el docente (tabla evaluaciones).
 * Sección, corte y componente deben ser del mismo año; el docente necesita la
 * asignación vigente de esa sección y materia (lo valida la aplicación).
 *
 * @property int $id
 * @property int $seccion_id
 * @property int $materia_id
 * @property int $corte_id
 * @property int $componente_id
 * @property string $nombre
 * @property Carbon|null $fecha
 * @property string $puntaje_maximo
 * @property int $creado_por
 */
class Evaluacion extends Model
{
    /** @use HasFactory<EvaluacionFactory> */
    use HasFactory;

    protected $table = 'evaluaciones';

    public $timestamps = false;

    protected $fillable = ['seccion_id', 'materia_id', 'corte_id', 'componente_id', 'nombre', 'fecha', 'puntaje_maximo', 'creado_por'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'puntaje_maximo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Seccion, $this> */
    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    /** @return BelongsTo<Materia, $this> */
    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class, 'materia_id');
    }

    /** @return BelongsTo<Corte, $this> */
    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class, 'corte_id');
    }

    /** @return BelongsTo<ComponenteNota, $this> */
    public function componente(): BelongsTo
    {
        return $this->belongsTo(ComponenteNota::class, 'componente_id');
    }

    /** Usuario que la creó (creado_por). @return BelongsTo<Usuario, $this> */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    /** @return HasMany<Calificacion, $this> */
    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'evaluacion_id');
    }
}
