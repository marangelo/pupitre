<?php

namespace App\Models;

use App\Enums\Moneda;
use Illuminate\Database\Eloquent\Model;

/**
 * Conteo del efectivo de un turno por billetes y monedas (tabla turno_conteos), al abrir y al cerrar.
 * Clave compuesta (turno_id, momento, moneda, denominacion): se crea y se lee, no se edita.
 *
 * @property int $turno_id
 * @property string $momento apertura|cierre
 * @property Moneda $moneda
 * @property string $denominacion
 * @property int $cantidad
 */
class TurnoConteo extends Model
{
    protected $table = 'turno_conteos';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['turno_id', 'momento', 'moneda', 'denominacion', 'cantidad'];

    protected function casts(): array
    {
        return ['moneda' => Moneda::class, 'cantidad' => 'integer'];
    }
}
