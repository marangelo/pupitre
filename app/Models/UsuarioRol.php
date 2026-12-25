<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Model;

/**
 * Fila de usuario_roles. La llave primaria es (usuario_id, rol): Eloquent no maneja
 * llaves compuestas, así que se usa solo para leer y crear; se borra con query.
 *
 * @property int $usuario_id
 * @property Rol $rol
 */
class UsuarioRol extends Model
{
    protected $table = 'usuario_roles';

    protected $primaryKey = 'usuario_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['usuario_id', 'rol'];

    protected function casts(): array
    {
        return ['rol' => Rol::class];
    }
}
