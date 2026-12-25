<?php

namespace App\Servicios\Personas;

use Illuminate\Support\Facades\DB;

/**
 * Código del alumno generado por el sistema: prefijo + correlativo (config personas.codigo_alumno),
 * p. ej. AL0000001. El siguiente es el mayor código con ese formato + 1; los códigos con otro
 * formato (cargados antes) no cuentan. El índice único de alumnos.codigo impide repetidos:
 * quien guarda reintenta si otro registro tomó el mismo número al mismo tiempo.
 */
class CodigoAlumno
{
    public function siguiente(): string
    {
        $prefijo = (string) config('personas.codigo_alumno.prefijo', 'AL');
        $digitos = (int) config('personas.codigo_alumno.digitos', 7);

        $ultimo = (int) DB::table('alumnos')
            ->whereRaw('codigo REGEXP ?', ['^'.preg_quote($prefijo, '/').'[0-9]{'.$digitos.'}$'])
            ->selectRaw('MAX(CAST(SUBSTRING(codigo, ?) AS UNSIGNED)) AS n', [mb_strlen($prefijo) + 1])
            ->value('n');

        return $prefijo.str_pad((string) ($ultimo + 1), $digitos, '0', STR_PAD_LEFT);
    }
}
