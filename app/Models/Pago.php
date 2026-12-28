<?php

namespace App\Models;

use App\Enums\MetodoPago;
use App\Enums\Moneda;
use Database\Factories\PagoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Recibo (tabla pagos): lo que se recibe. Su total (en C$) es la suma de pago_detalles.
 * Se recibe en una caja abierta (turno_id). En dólares: monto_recibido en US$, tipo_cambio del turno
 * y vuelto en córdobas.
 * Se anula, no se borra. fecha_pago no tiene valor automático en la base: enviarla siempre.
 *
 * @property int $id
 * @property string $numero_recibo
 * @property int|null $encargado_id
 * @property Carbon $fecha_pago
 * @property MetodoPago $metodo
 * @property string|null $referencia
 * @property int $registrado_por
 * @property bool $anulado
 * @property int|null $anulado_por
 * @property string|null $observaciones
 * @property int|null $turno_id
 * @property Moneda $moneda
 * @property string|null $monto_recibido
 * @property string|null $tipo_cambio
 * @property string $vuelto
 */
class Pago extends Model
{
    /** @use HasFactory<PagoFactory> */
    use HasFactory;

    protected $table = 'pagos';

    public $timestamps = false;

    protected $fillable = [
        'numero_recibo', 'encargado_id', 'fecha_pago', 'metodo', 'referencia',
        'registrado_por', 'anulado', 'anulado_por', 'observaciones',
        'turno_id', 'moneda', 'monto_recibido', 'tipo_cambio', 'vuelto',
    ];

    protected $attributes = ['anulado' => false, 'moneda' => 'NIO', 'vuelto' => 0];

    protected function casts(): array
    {
        return [
            'fecha_pago' => 'date',
            'metodo' => MetodoPago::class,
            'moneda' => Moneda::class,
            'anulado' => 'boolean',
        ];
    }

    /** Quién pagó, si está registrado. @return BelongsTo<Encargado, $this> */
    public function encargado(): BelongsTo
    {
        return $this->belongsTo(Encargado::class, 'encargado_id');
    }

    /** Usuario de caja que recibió el pago (registrado_por). @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    /** Usuario que anuló el recibo (anulado_por). @return BelongsTo<Usuario, $this> */
    public function anulador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'anulado_por');
    }

    /** Caja en la que se recibió. @return BelongsTo<TurnoCaja, $this> */
    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_id');
    }

    /** @return HasMany<PagoDetalle, $this> */
    public function detalles(): HasMany
    {
        return $this->hasMany(PagoDetalle::class, 'pago_id');
    }

    /**
     * Cargos a los que se aplicó este recibo (pivot->monto_aplicado).
     *
     * @return BelongsToMany<Cargo, $this>
     */
    public function cargos(): BelongsToMany
    {
        return $this->belongsToMany(Cargo::class, 'pago_detalles', 'pago_id', 'cargo_id')->withPivot('monto_aplicado');
    }

    #[Scope]
    protected function noAnulados(Builder $query): void
    {
        $query->where($query->qualifyColumn('anulado'), false);
    }
}
