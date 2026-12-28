<?php

namespace App\Models;

use App\Enums\Moneda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Efectivo que sale de la caja durante un turno (tabla caja_salidas): depósito al banco, entrega a
 * dirección, gasto menor. Se anula, no se borra.
 *
 * @property int $id
 * @property int $turno_id
 * @property Moneda $moneda
 * @property string $monto
 * @property string $motivo
 * @property int $registrado_por
 * @property Carbon $registrado_en
 * @property bool $anulado
 */
class CajaSalida extends Model
{
    protected $table = 'caja_salidas';

    public $timestamps = false;

    protected $fillable = ['turno_id', 'moneda', 'monto', 'motivo', 'registrado_por', 'registrado_en', 'anulado'];

    protected $attributes = ['anulado' => false];

    protected function casts(): array
    {
        return ['moneda' => Moneda::class, 'registrado_en' => 'datetime', 'anulado' => 'boolean'];
    }

    /** @return BelongsTo<TurnoCaja, $this> */
    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_id');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }
}
