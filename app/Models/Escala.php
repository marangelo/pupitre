<?php

namespace App\Models;

use Database\Factories\EscalaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Escala cualitativa (tabla escalas). Ej.: Escala de Calificaciones, Desempeño Personal y Ciudadano.
 *
 * @property int $id
 * @property string $nombre
 */
class Escala extends Model
{
    /** @use HasFactory<EscalaFactory> */
    use HasFactory;

    protected $table = 'escalas';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    /** @return HasMany<EscalaNivel, $this> */
    public function niveles(): HasMany
    {
        return $this->hasMany(EscalaNivel::class, 'escala_id');
    }

    /** @return HasMany<Materia, $this> */
    public function materias(): HasMany
    {
        return $this->hasMany(Materia::class, 'escala_id');
    }
}
