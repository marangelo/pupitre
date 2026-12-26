<?php

namespace App\Models;

use Database\Factories\SemestreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Semestre de un periodo (tabla semestres): número 1 o 2, con 2 cortes cada uno.
 * La nota del semestre se calcula, no se guarda.
 *
 * @property int $id
 * @property int $periodo_id
 * @property int $numero
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 */
class Semestre extends Model
{
    /** @use HasFactory<SemestreFactory> */
    use HasFactory;

    protected $table = 'semestres';

    public $timestamps = false;

    protected $fillable = ['periodo_id', 'numero', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return HasMany<Corte, $this> */
    public function cortes(): HasMany
    {
        return $this->hasMany(Corte::class, 'semestre_id');
    }
}
