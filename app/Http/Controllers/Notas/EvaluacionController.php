<?php

namespace App\Http\Controllers\Notas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notas\GuardarEvaluacionRequest;
use App\Models\Asignacion;
use App\Models\ComponenteNota;
use App\Models\Evaluacion;
use App\Servicios\Notas\Cortes;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Evaluaciones de una clase (sección + materia) en un corte. Solo el docente con la asignación
 * vigente; con el corte cerrado no se crean, cambian ni borran.
 */
class EvaluacionController extends Controller
{
    public function __construct(private readonly PermisosNotas $permisos, private readonly Cortes $cortes) {}

    public function create(Request $request, Asignacion $asignacion)
    {
        $this->permisos->autorizarAsignacion($request->user(), $asignacion);
        $cortes = $this->cortes->delPeriodo($asignacion->seccion()->value('periodo_id'));
        $corte = $this->cortes->elegir($cortes, $request->query('corte'));
        $componentes = $this->componentes($asignacion);

        $evaluacion = new Evaluacion(['corte_id' => $corte?->id, 'componente_id' => $componentes->first()?->id]);
        // "Acumulativo con el total": una sola evaluación de 100 puntos con la nota acumulada.
        if ($request->query('plantilla') === 'acumulativo') {
            $acumulativo = $componentes->first(fn (ComponenteNota $c) => mb_strtolower($c->nombre) === 'acumulativo') ?? $componentes->first();
            $evaluacion->fill(['nombre' => 'Acumulativo', 'componente_id' => $acumulativo?->id, 'puntaje_maximo' => (float) ($acumulativo?->porcentaje ?? 70)]);
        }

        return $this->formulario($asignacion, $evaluacion, $cortes, $componentes);
    }

    public function store(GuardarEvaluacionRequest $request, Asignacion $asignacion)
    {
        $evaluacion = Evaluacion::create($request->datos() + [
            'seccion_id' => $asignacion->seccion_id,
            'materia_id' => $asignacion->materia_id,
            'creado_por' => $request->user()->id,
        ]);

        return redirect()->route('notas.planilla', [$asignacion, 'corte' => $evaluacion->corte_id])
            ->with('ok', "Se creó «{$evaluacion->nombre}». Ya puedes poner las notas.");
    }

    public function edit(Request $request, Evaluacion $evaluacion)
    {
        $asignacion = $this->permisos->autorizarEvaluacion($request->user(), $evaluacion);

        return $this->formulario($asignacion, $evaluacion, $this->cortes->delPeriodo($asignacion->seccion()->value('periodo_id')), $this->componentes($asignacion));
    }

    public function update(GuardarEvaluacionRequest $request, Evaluacion $evaluacion)
    {
        $asignacion = $this->permisos->autorizarEvaluacion($request->user(), $evaluacion);
        $evaluacion->update($request->datos());

        return redirect()->route('notas.planilla', [$asignacion, 'corte' => $evaluacion->corte_id])
            ->with('ok', "Se guardaron los cambios de «{$evaluacion->nombre}».");
    }

    /** Borra la evaluación y sus notas (lo confirma el docente; el corte debe estar abierto). */
    public function destroy(Request $request, Evaluacion $evaluacion)
    {
        $asignacion = $this->permisos->autorizarEvaluacion($request->user(), $evaluacion);
        if ($evaluacion->corte()->value('cerrado')) {
            return back()->with('aviso', 'El corte está cerrado: ya no se pueden borrar sus evaluaciones.');
        }

        DB::transaction(function () use ($evaluacion) {
            $evaluacion->calificaciones()->delete();
            $evaluacion->delete();
        });

        return redirect()->route('notas.planilla', [$asignacion, 'corte' => $evaluacion->corte_id])
            ->with('ok', "Se borró «{$evaluacion->nombre}».");
    }

    private function componentes(Asignacion $asignacion)
    {
        return ComponenteNota::query()
            ->where('periodo_id', $asignacion->seccion()->value('periodo_id'))
            ->orderByDesc('porcentaje')
            ->get();
    }

    private function formulario(Asignacion $asignacion, Evaluacion $evaluacion, $cortes, $componentes)
    {
        $asignacion->loadMissing(['seccion:id,grado_id,nombre', 'seccion.grado:id,nombre', 'materia:id,nombre']);

        return view('notas.evaluacion-form', [
            'asignacion' => $asignacion,
            'evaluacion' => $evaluacion,
            'cortes' => $cortes,
            'componentes' => $componentes,
            'calificadas' => $evaluacion->exists ? $evaluacion->calificaciones()->count() : 0,
        ]);
    }
}
