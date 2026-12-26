<?php

namespace App\Models;

use Database\Factories\CalificacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Puntos de un alumno (matrícula) en una evaluación (tabla calificaciones).
 * Los puntos no superan el puntaje máximo y el alumno debe ser de la sección evaluada
 * (lo valida la aplicación).
 *
 * Sin timestamps de Eloquent: registrado_en tiene valor por defecto en MySQL pero no vuelve
 * al modelo al crear; la aplicación pone registrado_en y modificado_en explícitamente.
 *
 * @property int $id
 * @property int $evaluacion_id
 * @property int $matricula_id
 * @property string $puntos
 * @property string|null $observacion
 * @property int $registrado_por
 * @property Carbon $registrado_en
 * @property int|null $modificado_por
 * @property Carbon|null $modificado_en
 */
class Calificacion extends Model
{
    /** @use HasFactory<CalificacionFactory> */
    use HasFactory;

    protected $table = 'calificaciones';

    public $timestamps = false;

    protected $fillable = [
        'evaluacion_id', 'matricula_id', 'puntos', 'observacion',
        'registrado_por', 'registrado_en', 'modificado_por', 'modificado_en',
    ];

    protected function casts(): array
    {
        return [
            'puntos' => 'decimal:2',
            'registrado_en' => 'datetime',
            'modificado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<Evaluacion, $this> */
    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class, 'evaluacion_id');
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    /** Usuario que ingresó la nota (registrado_por). @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    /** Último usuario que la cambió (modificado_por). @return BelongsTo<Usuario, $this> */
    public function modificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'modificado_por');
    }
}
