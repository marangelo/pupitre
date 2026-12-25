<?php

namespace App\Models;

use Database\Factories\PeriodoLectivoFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * Año lectivo (tabla periodos_lectivos). Todo lo académico y los precios cuelgan de un periodo.
 *
 * @property int $id
 * @property string $nombre
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property string $nota_minima
 */
class PeriodoLectivo extends Model
{
    /** @use HasFactory<PeriodoLectivoFactory> */
    use HasFactory;

    protected $table = 'periodos_lectivos';

    public $timestamps = false;

    protected $fillable = ['nombre', 'fecha_inicio', 'fecha_fin', 'nota_minima'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'nota_minima' => 'decimal:2',
        ];
    }

    /** @return HasMany<Seccion, $this> */
    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'periodo_id');
    }

    /** @return HasMany<Matricula, $this> */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'periodo_id');
    }

    /** @return HasMany<Semestre, $this> */
    public function semestres(): HasMany
    {
        return $this->hasMany(Semestre::class, 'periodo_id');
    }

    /** @return HasManyThrough<Corte, Semestre, $this> */
    public function cortes(): HasManyThrough
    {
        return $this->hasManyThrough(Corte::class, Semestre::class, 'periodo_id', 'semestre_id');
    }

    /** @return HasMany<ComponenteNota, $this> */
    public function componentesNota(): HasMany
    {
        return $this->hasMany(ComponenteNota::class, 'periodo_id');
    }

    /** @return HasMany<Tarifa, $this> */
    public function tarifas(): HasMany
    {
        return $this->hasMany(Tarifa::class, 'periodo_id');
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'periodo_id');
    }

    /** Vigentes en la fecha dada (hoy si no se indica): fecha_inicio <= fecha <= fecha_fin. */
    #[Scope]
    protected function vigentes(Builder $query, DateTimeInterface|string|null $fecha = null): void
    {
        $dia = Carbon::parse($fecha ?? now())->toDateString();

        $query->where($query->qualifyColumn('fecha_inicio'), '<=', $dia)
            ->where($query->qualifyColumn('fecha_fin'), '>=', $dia);
    }

    /** 'en_curso', 'proximo' o 'terminado' según la fecha dada (hoy si no se indica). */
    public function estado(DateTimeInterface|string|null $fecha = null): string
    {
        $dia = Carbon::parse($fecha ?? now())->startOfDay();

        return match (true) {
            $dia->lt($this->fecha_inicio) => 'proximo',
            $dia->gt($this->fecha_fin) => 'terminado',
            default => 'en_curso',
        };
    }
}
