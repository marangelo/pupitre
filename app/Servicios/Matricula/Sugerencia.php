<?php

namespace App\Servicios\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Models\Alumno;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use Illuminate\Support\Collection;

/**
 * Lo que el sistema deduce al matricular, para no preguntarlo:
 *  - el tipo de ingreso, según sus matrículas anteriores (nunca vino → nuevo; vino el año
 *    anterior → continuidad; vino antes, pero no el año anterior → reingreso);
 *  - la sección sugerida: el grado siguiente al de su última matrícula (por grados.orden), o el
 *    mismo si se retiró. Es solo una sugerencia: el administrador elige.
 * $alumno debe traer matriculas con periodo y seccion.grado.
 */
final class Sugerencia
{
    public function __construct(private readonly AniosLectivos $anios) {}

    /** @return array{0: TipoIngreso, 1: ?string} tipo y por qué */
    public function tipo(Alumno $alumno, PeriodoLectivo $periodo): array
    {
        $previas = $this->previas($alumno, $periodo);
        $anterior = $this->anios->anterior($periodo);

        if ($anterior && $previas->contains('periodo_id', $anterior->id)) {
            return [TipoIngreso::Continuidad, "Estuvo en el colegio en {$anterior->nombre}."];
        }
        if ($previas->isNotEmpty()) {
            return [TipoIngreso::Reingreso, "Regresa: estuvo en el colegio en {$previas->first()->periodo->nombre}."];
        }

        return [TipoIngreso::Nuevo, 'Primera vez en el colegio.'];
    }

    /** Última matrícula antes de ese año (o null si nunca vino). */
    public function ultima(Alumno $alumno, PeriodoLectivo $periodo): ?Matricula
    {
        return $this->previas($alumno, $periodo)->first();
    }

    /** Sección sugerida entre las del año (de Cupos::delAnio), con cupo libre. */
    public function seccion(Alumno $alumno, PeriodoLectivo $periodo, Collection $secciones): ?Seccion
    {
        $ultima = $this->ultima($alumno, $periodo);
        $orden = $ultima?->seccion?->grado?->orden;
        if ($orden === null) {
            return null;
        }

        $libres = $secciones->filter(fn (Seccion $s) => $s->disponibles > 0);
        $mismo = $ultima->estado === EstadoMatricula::Retirada;
        $grado = $mismo
            ? $orden
            : $secciones->pluck('grado.orden')->filter(fn ($o) => $o > $orden)->min();

        return $grado === null ? null : $libres->first(fn (Seccion $s) => $s->grado->orden === $grado);
    }

    /** @return Collection<int, Matricula> de la más reciente a la más antigua */
    private function previas(Alumno $alumno, PeriodoLectivo $periodo): Collection
    {
        return $alumno->matriculas
            ->filter(fn (Matricula $m) => $m->periodo && $m->periodo->fecha_inicio->lt($periodo->fecha_inicio))
            ->sortByDesc(fn (Matricula $m) => $m->periodo->fecha_inicio)
            ->values();
    }
}
