<?php

namespace App\Models;

use Database\Factories\EscalaNivelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nivel de una escala (tabla escala_niveles). Ej.: AA Aprendizaje Avanzado, 90 a 100.
 * Se aplica a la nota ya redondeada. Los rangos de una escala no se cruzan ni dejan huecos
 * (lo valida la aplicación).
 *
 * @property int $id
 * @property int $escala_id
 * @property string $codigo
 * @property string $nombre
 * @property int $minimo
 * @property int $maximo
 */
class EscalaNivel extends Model
{
    /** @use HasFactory<EscalaNivelFactory> */
    use HasFactory;

    protected $table = 'escala_niveles';

    public $timestamps = false;

    protected $fillable = ['escala_id', 'codigo', 'nombre', 'minimo', 'maximo'];

    protected function casts(): array
    {
        return [
            'minimo' => 'integer',
            'maximo' => 'integer',
        ];
    }

    /** @return BelongsTo<Escala, $this> */
    public function escala(): BelongsTo
    {
        return $this->belongsTo(Escala::class, 'escala_id');
    }
}
