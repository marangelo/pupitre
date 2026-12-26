<?php

namespace App\Http\Controllers\Notas;

use App\Enums\EstadoMatricula;
use App\Http\Controllers\Controller;
use App\Models\Corte;
use App\Models\PeriodoLectivo;
use App\Servicios\Notas\Cortes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cierre de cortes (administrador). Con el corte cerrado (cortes.cerrado) el docente ya no puede
 * cambiar notas, y los padres lo ven en el portal (config notas.padres_ven_al_cerrar).
 */
class CorteController extends Controller
{
    public function index(Request $request, Cortes $cortesDelAnio)
    {
        $periodos = PeriodoLectivo::query()->orderByDesc('fecha_inicio')->get(['id', 'nombre', 'fecha_inicio']);
        $periodo = $periodos->firstWhere('id', (int) $request->query('periodo'))
            ?? $periodos->first(fn ($p) => $p->fecha_inicio->year === (int) now()->year)
            ?? $periodos->first();

        $cortes = $periodo ? $cortesDelAnio->delPeriodo($periodo->id) : collect();

        return view('notas.cortes', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'cortes' => $cortes,
            'avance' => $periodo ? $this->avance($periodo->id) : [],
            'clases' => $periodo ? $this->totalClases($periodo->id) : 0,
        ]);
    }

    public function estado(Request $request, Corte $corte)
    {
        $cerrar = $request->boolean('cerrado');
        $corte->forceFill(['cerrado' => $cerrar])->save();

        return back()->with('ok', $cerrar
            ? "Se cerró el corte {$corte->numero}. Los docentes ya no pueden cambiar sus notas."
            : "Se reabrió el corte {$corte->numero}. Los docentes pueden volver a cambiar sus notas.");
    }

    /** Clases esperadas en el año: secciones × materias del plan de su grado. */
    private function totalClases(int $periodoId): int
    {
        return DB::table('secciones as s')
            ->join('grado_materias as gm', 'gm.grado_id', '=', 's.grado_id')
            ->where('s.periodo_id', $periodoId)
            ->count();
    }

    /**
     * Avance por corte, en una consulta agregada:
     *   con_evaluaciones = clases (sección + materia) con al menos una evaluación;
     *   completas        = de ellas, las que tienen nota de cada alumno activo en cada evaluación.
     *
     * @return array<int, array{con_evaluaciones:int, completas:int, evaluaciones:int}> corte_id => avance
     */
    private function avance(int $periodoId): array
    {
        $activa = EstadoMatricula::Activa->value;

        $activos = DB::table('matriculas')->where('periodo_id', $periodoId)->where('estado', $activa)
            ->groupBy('seccion_id')->selectRaw('seccion_id, COUNT(*) AS n');

        $calificadas = DB::table('calificaciones as q')
            ->join('matriculas as mt', fn ($j) => $j->on('mt.id', '=', 'q.matricula_id')->where('mt.estado', '=', $activa))
            ->groupBy('q.evaluacion_id')->selectRaw('q.evaluacion_id, COUNT(*) AS n');

        $porClase = DB::table('evaluaciones as e')
            ->join('cortes as c', 'c.id', '=', 'e.corte_id')
            ->join('semestres as s', 's.id', '=', 'c.semestre_id')
            ->leftJoinSub($calificadas, 'q', 'q.evaluacion_id', '=', 'e.id')
            ->leftJoinSub($activos, 'a', 'a.seccion_id', '=', 'e.seccion_id')
            ->where('s.periodo_id', $periodoId)
            ->groupBy('e.corte_id', 'e.seccion_id', 'e.materia_id')
            ->selectRaw('e.corte_id, COUNT(*) AS evaluaciones, SUM(COALESCE(q.n, 0)) AS notas, COUNT(*) * MAX(COALESCE(a.n, 0)) AS esperadas');

        return DB::query()->fromSub($porClase, 'x')
            ->groupBy('x.corte_id')
            ->selectRaw('x.corte_id, COUNT(*) AS con_evaluaciones, SUM(CASE WHEN x.notas >= x.esperadas THEN 1 ELSE 0 END) AS completas, SUM(x.evaluaciones) AS evaluaciones')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->corte_id => [
                'con_evaluaciones' => (int) $r->con_evaluaciones,
                'completas' => (int) $r->completas,
                'evaluaciones' => (int) $r->evaluaciones,
            ]])
            ->all();
    }
}
