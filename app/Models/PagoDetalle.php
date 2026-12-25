<?php

namespace App\Models;

use Database\Factories\PagoDetalleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parte de un recibo aplicada a un cargo (tabla pago_detalles). La llave primaria es
 * (pago_id, cargo_id): Eloquent no maneja llaves compuestas, así que $primaryKey es pago_id
 * y setKeysForSaveQuery() agrega cargo_id para que save() y delete() toquen solo esta fila.
 * Lo aplicado no debe superar el saldo del cargo (lo valida la aplicación).
 *
 * @property int $pago_id
 * @property int $cargo_id
 * @property string $monto_aplicado
 */
class PagoDetalle extends Model
{
    /** @use HasFactory<PagoDetalleFactory> */
    use HasFactory;

    protected $table = 'pago_detalles';

    protected $primaryKey = 'pago_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['pago_id', 'cargo_id', 'monto_aplicado'];

    protected function casts(): array
    {
        return ['monto_aplicado' => 'decimal:2'];
    }

    /** @return BelongsTo<Pago, $this> */
    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    /** @return BelongsTo<Cargo, $this> */
    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    /** @param  Builder<static>  $query */
    protected function setKeysForSaveQuery($query): Builder
    {
        return $query->where('pago_id', $this->getOriginal('pago_id') ?? $this->pago_id)
            ->where('cargo_id', $this->getOriginal('cargo_id') ?? $this->cargo_id);
    }
}
