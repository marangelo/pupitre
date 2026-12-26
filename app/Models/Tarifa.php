<?php

namespace App\Models;

use Database\Factories\TarifaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Precio de un concepto por grado y año (tabla tarifas). Cambiarla no cambia los cargos
 * ya generados: el precio se copia al cargo.
 *
 * @property int $id
 * @property int $concepto_id
 * @property int $periodo_id
 * @property int $grado_id
 * @property string $monto
 */
class Tarifa extends Model
{
    /** @use HasFactory<TarifaFactory> */
    use HasFactory;

    protected $table = 'tarifas';

    public $timestamps = false;

    protected $fillable = ['concepto_id', 'periodo_id', 'grado_id', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    /** @return BelongsTo<ConceptoCobro, $this> */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(ConceptoCobro::class, 'concepto_id');
    }

    /** @return BelongsTo<PeriodoLectivo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoLectivo::class, 'periodo_id');
    }

    /** @return BelongsTo<Grado, $this> */
    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }
}
