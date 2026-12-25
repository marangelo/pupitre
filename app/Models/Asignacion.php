<?php

namespace App\Models;

use Database\Factories\AsignacionFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Qué docente imparte una materia en una sección (tabla asignaciones). Es un historial:
 * en un relevo se llena fecha_fin del registro anterior y se crea otro, no se sobrescribe.
 * El docente solo pone notas donde tiene una asignación vigente.
 *
 * @property int $id
 * @property int $seccion_id
 * @property int $materia_id
 * @property int $docente_id
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property string|null $motivo_fin
 */
class Asignacion extends Model
{
    /** @use HasFactory<AsignacionFactory> */
    use HasFactory;

    protected $table = 'asignaciones';

    public $timestamps = false;

    protected $fillable = ['seccion_id', 'materia_id', 'docente_id', 'fecha_inicio', 'fecha_fin', 'motivo_fin'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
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

    /** @return BelongsTo<Docente, $this> */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }

    /** Vigentes en la fecha dada (hoy si no se indica): fecha_inicio <= fecha y fecha_fin vacía o >= fecha. */
    #[Scope]
    protected function vigentes(Builder $query, DateTimeInterface|string|null $fecha = null): void
    {
        $dia = Carbon::parse($fecha ?? now())->toDateString();

        $query->where($query->qualifyColumn('fecha_inicio'), '<=', $dia)
            ->where(fn (Builder $q) => $q->whereNull($q->qualifyColumn('fecha_fin'))->orWhere($q->qualifyColumn('fecha_fin'), '>=', $dia));
    }
}
