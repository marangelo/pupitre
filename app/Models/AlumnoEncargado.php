<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Fila de alumno_encargados, usada como pivote de Alumno::encargados() y
 * Encargado::alumnos(). Existe solo para convertir los campos a booleano.
 * Se escribe con attach() / updateExistingPivot() / detach().
 *
 * @property int $alumno_id
 * @property int $encargado_id
 * @property string $parentesco
 * @property bool $es_principal
 * @property bool $acceso_en_linea
 */
class AlumnoEncargado extends Pivot
{
    protected $table = 'alumno_encargados';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'es_principal' => 'boolean',
            'acceso_en_linea' => 'boolean',
        ];
    }
}
