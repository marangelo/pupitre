<?php

namespace App\Models;

use Database\Factories\ActividadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Evento del año (tabla actividades). Ej.: paseo, marchas patrias. Sus precios están en actividad_costos.
 *
 * @property int $id
 * @property int $periodo_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property Carbon|null $fecha
 * @property bool $obligatoria
 */
class Actividad extends Model
{
    /** @use HasFactory<ActividadFactory> */
    use HasFactory;

    protected $table = 'actividades';

    public $timestamps = false;

    protected $fillable = ['periodo_id', 'nombre', 'descripcion', 'fecha', 'obligatoria'];

    protected $attributes = ['obligatoria' => false];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'obligatoria' => 'boolean',
        ];
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return HasMany<ActividadCosto, $this> */
    public function costos(): HasMany
    {
        return $this->hasMany(ActividadCosto::class, 'actividad_id');
    }

    /** @return HasMany<Cargo, $this> */
    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class, 'actividad_id');
    }
}
