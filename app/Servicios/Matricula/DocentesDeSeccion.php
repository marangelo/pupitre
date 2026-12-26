<?php

namespace App\Servicios\Matricula;

use App\Models\Asignacion;
use App\Models\Materia;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

/**
 * Quién da cada materia del plan en una sección y quién es su guía, a una fecha de referencia.
 *
 * "Actual" = el registro vigente en esa fecha (scope vigentes()); si no hay, el próximo que
 * empieza después (asignación ya planificada para el año que viene).
 */
final class DocentesDeSeccion
{
    /**
     * Materias del plan del grado de la sección, en el orden del boletín.
     *
     * @return Collection<int, Materia>
     */
    public function plan(Seccion $seccion): Collection
    {
        return Materia::query()
            ->select('materias.id', 'materias.codigo', 'materias.nombre', 'materias.orden_boletin')
            ->join('grado_materias', 'grado_materias.materia_id', '=', 'materias.id')
            ->where('grado_materias.grado_id', $seccion->grado_id)
            ->orderBy('materias.orden_boletin')
            ->orderBy('materias.nombre')
            ->get();
    }

    /** Asignación actual de cada materia: [materia_id => Asignacion]. @return BaseCollection<int, Asignacion> */
    public function actualesPorMateria(Seccion $seccion, Carbon $referencia): BaseCollection
    {
        $base = fn () => Asignacion::query()->where('seccion_id', $seccion->id)->with('docente:id,nombres,apellidos,activo');

        $vigentes = $base()->vigentes($referencia)->orderBy('fecha_inicio')->get()->keyBy('materia_id');
        $proximas = $base()->where('fecha_inicio', '>', $referencia->toDateString())->orderByDesc('fecha_inicio')->get()->keyBy('materia_id');

        return $proximas->replace($vigentes);
    }

    public function guiaActual(Seccion $seccion, Carbon $referencia): ?SeccionGuia
    {
        $base = fn () => SeccionGuia::query()->where('seccion_id', $seccion->id)->with('docente:id,nombres,apellidos,activo');

        return $base()->vigentes($referencia)->first()
            ?? $base()->where('fecha_inicio', '>', $referencia->toDateString())->orderBy('fecha_inicio')->first();
    }

    /**
     * Cuántas materias tiene el plan de cada grado: [grado_id => n] (una consulta agregada).
     *
     * @param  list<int>  $gradoIds
     * @return array<int, int>
     */
    public function materiasPorGrado(array $gradoIds): array
    {
        return DB::table('grado_materias')
            ->whereIn('grado_id', $gradoIds)
            ->selectRaw('grado_id, COUNT(*) AS n')
            ->groupBy('grado_id')
            ->pluck('n', 'grado_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /**
     * Secciones de un año con su grado, el número de materias con docente vigente y el guía vigente.
     *
     * @return Collection<int, Seccion>
     */
    public function resumenDelAnio(int $periodoId, Carbon $referencia): Collection
    {
        $secciones = Seccion::query()
            ->select('secciones.*')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->where('secciones.periodo_id', $periodoId)
            ->with([
                'grado:id,nombre,orden',
                // Vigente o por empezar (la grilla también muestra las que empiezan después).
                'guias' => fn ($q) => $q->where(fn ($w) => $w->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $referencia->toDateString()))
                    ->orderBy('fecha_inicio')->with('docente:id,nombres,apellidos'),
            ])
            // Materias del plan con profesor vigente o por empezar (distintas: un relevo programado no cuenta doble).
            ->addSelect(['con_docente' => DB::table('asignaciones')->selectRaw('COUNT(DISTINCT asignaciones.materia_id)')
                ->whereColumn('asignaciones.seccion_id', 'secciones.id')
                ->where(fn ($w) => $w->whereNull('asignaciones.fecha_fin')->orWhere('asignaciones.fecha_fin', '>=', $referencia->toDateString()))
                ->whereExists(fn ($e) => $e->select(DB::raw(1))->from('grado_materias')
                    ->whereColumn('grado_materias.materia_id', 'asignaciones.materia_id')
                    ->whereColumn('grado_materias.grado_id', 'secciones.grado_id'))])
            ->orderBy('grados.orden')
            ->orderBy('secciones.nombre')
            ->get();

        $plan = $this->materiasPorGrado($secciones->pluck('grado_id')->unique()->values()->all());
        $secciones->each(fn (Seccion $s) => $s->setAttribute('en_plan', $plan[$s->grado_id] ?? 0)->setAttribute('con_docente', (int) $s->con_docente));

        return $secciones;
    }
}
