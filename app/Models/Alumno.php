<?php

namespace App\Models;

use App\Enums\Sexo;
use Database\Factories\AlumnoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Alumno (tabla alumnos). Se registra una sola vez; cada año se le agrega una matrícula.
 *
 * @property int $id
 * @property string $codigo
 * @property string|null $documento
 * @property string $nombres
 * @property string $apellidos
 * @property Carbon $fecha_nacimiento
 * @property Sexo $sexo
 * @property string|null $direccion
 * @property string|null $foto_ruta
 * @property bool $activo
 * @property Carbon $creado_en
 * @property AlumnoEncargado|null $pivot
 */
class Alumno extends Model
{
    /** @use HasFactory<AlumnoFactory> */
    use HasFactory;

    protected $table = 'alumnos';

    // Solo existe creado_en (lo pone MySQL); no hay columna de modificación.
    const CREATED_AT = 'creado_en';

    const UPDATED_AT = null;

    protected $fillable = ['codigo', 'documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo', 'direccion', 'foto_ruta', 'activo'];

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'sexo' => Sexo::class,
            'activo' => 'boolean',
            'creado_en' => 'datetime',
        ];
    }

    /** @return HasMany<Matricula, $this> */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'alumno_id');
    }

    /**
     * Padres, madres o tutores (tabla alumno_encargados).
     *
     * @return BelongsToMany<Encargado, $this, AlumnoEncargado, 'pivot'>
     */
    public function encargados(): BelongsToMany
    {
        return $this->belongsToMany(Encargado::class, 'alumno_encargados', 'alumno_id', 'encargado_id')
            ->using(AlumnoEncargado::class)
            ->withPivot(['parentesco', 'es_principal', 'acceso_en_linea']);
    }
}
