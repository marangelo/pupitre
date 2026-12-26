<?php

namespace App\Models;

use Database\Factories\EncargadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Padre, madre o tutor (tabla encargados). Solo ve a sus hijos, y solo los que tienen
 * acceso_en_linea en alumno_encargados: filtrar siempre en el servidor.
 *
 * @property int $id
 * @property string|null $documento
 * @property string $nombres
 * @property string $apellidos
 * @property string $telefono
 * @property string|null $correo
 * @property AlumnoEncargado|null $pivot
 */
class Encargado extends Model
{
    /** @use HasFactory<EncargadoFactory> */
    use HasFactory;

    protected $table = 'encargados';

    public $timestamps = false;

    protected $fillable = ['documento', 'nombres', 'apellidos', 'telefono', 'correo'];

    /** Cuenta de acceso (usuarios.encargado_id). @return HasOne<Usuario, $this> */
    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'encargado_id');
    }

    /**
     * Todos sus alumnos, con o sin acceso en línea (ver el campo pivot acceso_en_linea).
     *
     * @return BelongsToMany<Alumno, $this, AlumnoEncargado, 'pivot'>
     */
    public function alumnos(): BelongsToMany
    {
        return $this->belongsToMany(Alumno::class, 'alumno_encargados', 'encargado_id', 'alumno_id')
            ->using(AlumnoEncargado::class)
            ->withPivot(['parentesco', 'es_principal', 'acceso_en_linea']);
    }

    /** Recibos que pagó. @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'encargado_id');
    }
}
