<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Builder;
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

    /** Llave compuesta (usuario_id, rol): save() y delete() tocan solo esta fila, no todos los roles del usuario. */
    protected function setKeysForSaveQuery($query): Builder
    {
        return $query->where('usuario_id', $this->getOriginal('usuario_id') ?? $this->usuario_id)
            ->where('rol', $this->getRawOriginal('rol') ?? $this->getAttributes()['rol']);
    }
}
