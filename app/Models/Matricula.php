<?php

namespace App\Models;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use Database\Factories\MatriculaFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ingreso de un alumno a una sección en un periodo (tabla matriculas). Una por alumno y año.
 * Notas, asistencia y cargos cuelgan de la matrícula, no del alumno.
 *
 * periodo_id debe ser el de la sección: la llave foránea (seccion_id, periodo_id) lo exige.
 * fecha_matricula no tiene valor automático en la base: enviarla siempre.
 *
 * @property int $id
 * @property int $alumno_id
 * @property int $seccion_id
 * @property int $periodo_id
 * @property Carbon $fecha_matricula
 * @property TipoIngreso $tipo
 * @property EstadoMatricula $estado
 * @property string|null $colegio_procedencia
 * @property Carbon|null $fecha_retiro
 * @property string|null $motivo_retiro
 * @property string|null $observaciones
 */
class Matricula extends Model
{
    /** @use HasFactory<MatriculaFactory> */
    use HasFactory;

    protected $table = 'matriculas';

    public $timestamps = false;

    protected $fillable = [
        'alumno_id', 'seccion_id', 'periodo_id', 'fecha_matricula', 'tipo', 'estado',
        'colegio_procedencia', 'fecha_retiro', 'motivo_retiro', 'observaciones',
    ];

    protected $attributes = [
        'tipo' => 'nuevo',
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'fecha_matricula' => 'date',
            'tipo' => TipoIngreso::class,
            'estado' => EstadoMatricula::class,
            'fecha_retiro' => 'date',
        ];
    }

    /** @return BelongsTo<Alumno, $this> */
    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'alumno_id');
    }

    /** @return BelongsTo<Seccion, $this> */
    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return HasMany<Cargo, $this> */
    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class, 'matricula_id');
    }

    /** @return HasMany<Calificacion, $this> */
    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'matricula_id');
    }

    /** @return HasMany<AsistenciaCorte, $this> */
    public function asistencias(): HasMany
    {
        return $this->hasMany(AsistenciaCorte::class, 'matricula_id');
    }

    /** Matrículas en estado activa. */
    #[Scope]
    protected function activas(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoMatricula::Activa->value);
    }
}
