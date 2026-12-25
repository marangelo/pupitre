<?php

namespace App\Models;

use App\Enums\TipoConcepto;
use Database\Factories\ConceptoCobroFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de lo que el colegio puede cobrar (tabla conceptos_cobro).
 *
 * @property int $id
 * @property string $nombre
 * @property TipoConcepto $tipo
 * @property bool $activo
 */
class ConceptoCobro extends Model
{
    /** @use HasFactory<ConceptoCobroFactory> */
    use HasFactory;

    protected $table = 'conceptos_cobro';

    public $timestamps = false;

    protected $fillable = ['nombre', 'tipo', 'activo'];

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return [
            'tipo' => TipoConcepto::class,
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<Tarifa, $this> */
    public function tarifas(): HasMany
    {
        return $this->hasMany(Tarifa::class, 'concepto_id');
    }

    /** @return HasMany<ActividadCosto, $this> */
    public function actividadCostos(): HasMany
    {
        return $this->hasMany(ActividadCosto::class, 'concepto_id');
    }

    /** @return HasMany<Cargo, $this> */
    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class, 'concepto_id');
    }
}
