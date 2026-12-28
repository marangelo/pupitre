<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Turno de caja (tabla turnos_caja): de la apertura al cierre. cerrado_en vacío = abierta.
 * Fondo y contado se calculan de turno_conteos; esperado_* se guarda al cerrar (acta del cierre).
 * Reglas y cálculos: App\Servicios\Cobros\Caja.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $abierto_por
 * @property Carbon $abierto_en
 * @property string $tipo_cambio
 * @property int|null $cerrado_por
 * @property Carbon|null $cerrado_en
 * @property string|null $esperado_cordobas
 * @property string|null $esperado_dolares
 * @property string|null $observaciones
 * @property int|null $revisado_por
 * @property Carbon|null $revisado_en
 * @property string|null $nota_revision
 */
class TurnoCaja extends Model
{
    protected $table = 'turnos_caja';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id', 'abierto_por', 'abierto_en', 'tipo_cambio', 'cerrado_por', 'cerrado_en',
        'esperado_cordobas', 'esperado_dolares', 'observaciones', 'revisado_por', 'revisado_en', 'nota_revision',
    ];

    protected function casts(): array
    {
        return [
            'abierto_en' => 'datetime',
            'cerrado_en' => 'datetime',
            'revisado_en' => 'datetime',
        ];
    }

    public function abierto(): bool
    {
        return $this->cerrado_en === null;
    }

    /** Cajera dueña de la caja. @return BelongsTo<Usuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function abridor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'abierto_por');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function cerrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }

    /** @return HasMany<TurnoConteo, $this> */
    public function conteos(): HasMany
    {
        return $this->hasMany(TurnoConteo::class, 'turno_id');
    }

    /** @return HasMany<CajaSalida, $this> */
    public function salidas(): HasMany
    {
        return $this->hasMany(CajaSalida::class, 'turno_id');
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'turno_id');
    }

    #[Scope]
    protected function abiertos(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('cerrado_en'));
    }
}
