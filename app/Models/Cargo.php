<?php

namespace App\Models;

use Database\Factories\CargoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Lo que el alumno DEBE (tabla cargos). Se anula, no se borra. El saldo se calcula, no se guarda.
 * monto es una copia del precio al generar el cargo.
 * fecha_emision no tiene valor automático en la base: enviarla siempre.
 *
 * @property int $id
 * @property int $matricula_id
 * @property int $concepto_id
 * @property int|null $actividad_id
 * @property Carbon|null $mes
 * @property string|null $descripcion
 * @property string $monto
 * @property string $descuento
 * @property Carbon $fecha_emision
 * @property Carbon $fecha_vencimiento
 * @property bool $anulado
 */
class Cargo extends Model
{
    /** @use HasFactory<CargoFactory> */
    use HasFactory;

    protected $table = 'cargos';

    public $timestamps = false;

    protected $fillable = [
        'matricula_id', 'concepto_id', 'actividad_id', 'mes', 'descripcion',
        'monto', 'descuento', 'fecha_emision', 'fecha_vencimiento', 'anulado',
    ];

    protected $attributes = [
        'descuento' => 0,
        'anulado' => false,
    ];

    protected function casts(): array
    {
        return [
            'mes' => 'date',
            'monto' => 'decimal:2',
            'descuento' => 'decimal:2',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'anulado' => 'boolean',
        ];
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    /** @return BelongsTo<ConceptoCobro, $this> */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(ConceptoCobro::class, 'concepto_id');
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }

    /** Lo aplicado de cada recibo, incluidos los anulados. @return HasMany<PagoDetalle, $this> */
    public function detalles(): HasMany
    {
        return $this->hasMany(PagoDetalle::class, 'cargo_id');
    }

    /**
     * Recibos que abonaron a este cargo, incluidos los anulados (pivot->monto_aplicado).
     *
     * @return BelongsToMany<Pago, $this>
     */
    public function pagos(): BelongsToMany
    {
        return $this->belongsToMany(Pago::class, 'pago_detalles', 'cargo_id', 'pago_id')->withPivot('monto_aplicado');
    }

    #[Scope]
    protected function noAnulados(Builder $query): void
    {
        $query->where($query->qualifyColumn('anulado'), false);
    }
}
