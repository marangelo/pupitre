<?php

namespace App\Models;

use App\Enums\Sexo;
use Database\Factories\DocenteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Docente (tabla docentes). Si deja el colegio: fecha_salida, activo = false y se desactiva su usuario.
 *
 * @property int $id
 * @property string $documento
 * @property string $nombres
 * @property string $apellidos
 * @property Carbon|null $fecha_nacimiento
 * @property Sexo|null $sexo
 * @property string|null $direccion
 * @property string|null $telefono
 * @property string|null $correo
 * @property string|null $foto_ruta
 * @property string|null $especialidad
 * @property Carbon|null $fecha_ingreso
 * @property Carbon|null $fecha_salida
 * @property string|null $contacto_emergencia
 * @property string|null $telefono_emergencia
 * @property bool $activo
 */
class Docente extends Model
{
    /** @use HasFactory<DocenteFactory> */
    use HasFactory;

    protected $table = 'docentes';

    public $timestamps = false;

    protected $fillable = [
        'documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo', 'direccion', 'telefono', 'correo',
        'foto_ruta', 'especialidad', 'fecha_ingreso', 'fecha_salida', 'contacto_emergencia', 'telefono_emergencia', 'activo',
    ];

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'sexo' => Sexo::class,
            'fecha_ingreso' => 'date',
            'fecha_salida' => 'date',
            'activo' => 'boolean',
        ];
    }

    /** Cuenta de acceso (usuarios.docente_id). @return HasOne<Usuario, $this> */
    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'docente_id');
    }

    /** Historial de sección + materia que imparte. @return HasMany<Asignacion, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'docente_id');
    }

    /** Historial de secciones de las que es guía. @return HasMany<SeccionGuia, $this> */
    public function guias(): HasMany
    {
        return $this->hasMany(SeccionGuia::class, 'docente_id');
    }
}
