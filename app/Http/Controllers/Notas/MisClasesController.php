<?php

namespace App\Http\Controllers\Notas;

use App\Http\Controllers\Controller;
use App\Models\Asignacion;
use App\Models\Calificacion;
use App\Models\ComponenteNota;
use App\Models\Evaluacion;
use App\Models\Matricula;
use App\Servicios\Notas\CalculadoraNotas;
use App\Servicios\Notas\Cortes;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Mis clases" del docente: con la forma del boletín, una tarjeta por sección con sus clases
 * y el promedio de la sección por corte, semestre y final. Por cada clase,
 * por cada una, la planilla de calificaciones de un corte.
 * Regla 2: ser guía de una sección no da acceso a las notas de otras materias.
 */
class MisClasesController extends Controller
{
    public function __construct(private readonly PermisosNotas $permisos, private readonly Cortes $cortes) {}

    public function index(Request $request, CalculadoraNotas $calculadora)
    {
        $usuario = $request->user();
        if (! $usuario->docente_id) {
            return view('notas.index', ['sinExpediente' => true, 'secciones' => collect(), 'cortes' => collect(), 'conteos' => [], 'promedios' => [], 'guias' => []]);
        }

        $asignaciones = $this->permisos->asignacionesVigentes($usuario)
            ->with(['seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre,orden', 'seccion.periodo:id,nombre,nota_minima', 'materia:id,nombre,orden_boletin'])
            ->get()
            ->sortBy(fn (Asignacion $a) => sprintf('%s|%08d|%s|%04d', $a->seccion->periodo->nombre, $a->seccion->grado->orden, $a->seccion->nombre, $a->materia->orden_boletin));

        $cortes = $this->cortes->delPeriodo($asignaciones->pluck('seccion.periodo_id')->unique()->values()->all())->groupBy('periodo_id');

        // Evaluaciones por clase y corte (una consulta agregada).
        $conteos = [];
        if ($asignaciones->isNotEmpty()) {
            DB::table('evaluaciones')
                ->whereIn('seccion_id', $asignaciones->pluck('seccion_id')->unique()->all())
                ->whereIn('materia_id', $asignaciones->pluck('materia_id')->unique()->all())
                ->groupBy('seccion_id', 'materia_id', 'corte_id')
                ->selectRaw('seccion_id, materia_id, corte_id, COUNT(*) AS n')
                ->get()
                ->each(function ($r) use (&$conteos) {
                    $conteos["{$r->seccion_id}-{$r->materia_id}-{$r->corte_id}"] = (int) $r->n;
                });
        }

        return view('notas.index', [
            'sinExpediente' => false,
            'secciones' => $asignaciones->groupBy('seccion_id'),
            'cortes' => $cortes,
            'conteos' => $conteos,
            'promedios' => $calculadora->promediosDeClase(
                $asignaciones->pluck('seccion_id')->unique()->values()->all(),
                $asignaciones->pluck('materia_id')->unique()->values()->all(),
            ),
            'guias' => $this->permisos->guiasVigentes($usuario)->pluck('seccion_id')->map(fn ($i) => (int) $i)->all(),
        ]);
    }

    /** Planilla de una clase en un corte: alumnos activos × evaluaciones, editable en línea. */
    public function planilla(Request $request, Asignacion $asignacion, CalculadoraNotas $calculadora)
    {
        $this->permisos->autorizarAsignacion($request->user(), $asignacion);
        $asignacion->load(['seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre,nota_minima', 'materia:id,nombre']);

        $cortes = $this->cortes->delPeriodo($asignacion->seccion->periodo_id);
        $corte = $this->cortes->elegir($cortes, $request->query('corte'));

        $evaluaciones = collect();
        $matriculas = collect();
        $puntos = [];
        $notas = [];
        if ($corte) {
            $evaluaciones = Evaluacion::query()
                ->where('seccion_id', $asignacion->seccion_id)
                ->where('materia_id', $asignacion->materia_id)
                ->where('corte_id', $corte->id)
                ->with('componente:id,nombre,porcentaje')
                ->orderByRaw('fecha IS NULL, fecha')->orderBy('id')
                ->get();

            $matriculas = Matricula::query()
                ->select('matriculas.id', 'matriculas.alumno_id', 'matriculas.seccion_id')
                ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
                ->where('matriculas.seccion_id', $asignacion->seccion_id)
                ->activas()
                ->orderBy('alumnos.apellidos')->orderBy('alumnos.nombres')
                ->with('alumno:id,codigo,nombres,apellidos')
                ->get();

            if ($evaluaciones->isNotEmpty() && $matriculas->isNotEmpty()) {
                Calificacion::query()
                    ->whereIn('evaluacion_id', $evaluaciones->modelKeys())
                    ->whereIn('matricula_id', $matriculas->modelKeys())
                    ->get(['evaluacion_id', 'matricula_id', 'puntos'])
                    ->each(function (Calificacion $c) use (&$puntos) {
                        $puntos[$c->matricula_id][$c->evaluacion_id] = $c->puntos;
                    });
                $notas = $calculadora->notaDelCorte($matriculas->modelKeys(), $asignacion->materia_id, $corte->id);
            }
        }

        $componentes = ComponenteNota::query()->where('periodo_id', $asignacion->seccion->periodo_id)->orderByDesc('porcentaje')->get();

        return view('notas.planilla', [
            'asignacion' => $asignacion,
            'cortes' => $cortes,
            'corte' => $corte,
            'evaluaciones' => $evaluaciones,
            'matriculas' => $matriculas,
            'puntos' => $puntos,
            'notas' => $notas,
            'componentes' => $componentes,
        ]);
    }
}
