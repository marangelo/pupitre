<?php

namespace App\Models;

use App\Enums\Sexo;
use Database\Factories\ActividadCostoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Precio de un concepto de una actividad (tabla actividad_costos). Alcance: sección, grado o
 * general (ambos vacíos), y opcionalmente por sexo. No puede tener grado y sección a la vez,
 * y la sección debe ser del periodo de la actividad (lo valida la aplicación).
 *
 * @property int $id
 * @property int $actividad_id
 * @property int $concepto_id
 * @property int|null $grado_id
 * @property int|null $seccion_id
 * @property Sexo|null $sexo
 * @property string $monto
 */
class ActividadCosto extends Model
{
    /** @use HasFactory<ActividadCostoFactory> */
    use HasFactory;

    protected $table = 'actividad_costos';

    public $timestamps = false;

    protected $fillable = ['actividad_id', 'concepto_id', 'grado_id', 'seccion_id', 'sexo', 'monto'];

    protected function casts(): array
    {
        return [
            'sexo' => Sexo::class,
            'monto' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }

    /** @return BelongsTo<ConceptoCobro, $this> */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(ConceptoCobro::class, 'concepto_id');
    }

    /** @return BelongsTo<Grado, $this> */
    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    /** @return BelongsTo<Seccion, $this> */
    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }
}
