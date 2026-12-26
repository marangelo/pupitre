<?php

namespace App\Http\Controllers\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\CerrarAsignacionRequest;
use App\Http\Requests\Matricula\GuiaRequest;
use App\Http\Requests\Matricula\RelevoRequest;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Servicios\Matricula\AniosLectivos;
use App\Servicios\Matricula\DocentesDeSeccion;
use App\Servicios\Matricula\Relevo;
use Illuminate\Http\Request;

/**
 * Docente guía de una sección: un solo guía a la vez; el relevo cierra el vigente y crea otro.
 * Ser guía no da permiso para poner notas de otras materias.
 */
class GuiaController extends Controller
{
    /** Con guía actual: formulario de relevo. Sin guía: formulario para asignarlo. */
    public function create(Request $request, AniosLectivos $anios, DocentesDeSeccion $docentes)
    {
        $seccion = Seccion::query()->with('grado:id,nombre', 'periodo:id,nombre,fecha_inicio,fecha_fin')->findOrFail($request->integer('seccion'));
        $guia = $docentes->guiaActual($seccion, $anios->fechaReferencia($seccion->periodo));

        if ($guia) {
            $guia->setRelation('seccion', $seccion);

            return view('matricula.asignaciones.relevo', [
                'registro' => $guia,
                'titulo' => 'Relevo de docente guía',
                'que' => 'Docente guía',
                'accion' => route('asignaciones.guia.relevar', $guia),
                'docentes' => AsignacionController::opcionesDocentes(except: $guia->docente_id),
                'fecha' => AsignacionController::inicioSugerido($seccion->periodo, $guia->fecha_inicio->copy()->addDay()),
            ]);
        }

        return view('matricula.asignaciones.guia', [
            'seccion' => $seccion,
            'docentes' => AsignacionController::opcionesDocentes(),
            'fechaInicio' => AsignacionController::inicioSugerido($seccion->periodo),
        ]);
    }

    public function store(GuiaRequest $request, Relevo $relevo)
    {
        $d = $request->validated();
        $relevo->asignarGuia($d['seccion_id'], $d['docente_id'], $d['fecha_inicio']);

        return $this->volver(Seccion::query()->findOrFail($d['seccion_id']), 'Docente guía asignado.');
    }

    public function relevar(RelevoRequest $request, SeccionGuia $guia, Relevo $relevo)
    {
        $relevo->relevar($guia, $request->integer('docente_id'), $request->date('fecha'), trim($request->input('motivo')));

        return $this->volver($guia->seccion()->firstOrFail(), 'Relevo de guía registrado. El historial conserva al anterior.');
    }

    public function cerrar(SeccionGuia $guia)
    {
        $guia->load('docente:id,nombres,apellidos', 'seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre');

        return view('matricula.asignaciones.cerrar', [
            'registro' => $guia,
            'titulo' => 'Cerrar guía',
            'que' => 'Docente guía',
            'accion' => route('asignaciones.guia.cerrar.store', $guia),
        ]);
    }

    public function cerrarGuardar(CerrarAsignacionRequest $request, SeccionGuia $guia, Relevo $relevo)
    {
        $relevo->cerrar($guia, $request->date('fecha_fin'), trim($request->input('motivo_fin')));

        return $this->volver($guia->seccion()->firstOrFail(), 'Guía cerrada. La sección queda sin guía desde el día siguiente.');
    }

    private function volver(Seccion $seccion, string $mensaje)
    {
        return redirect()->route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id])->with('ok', $mensaje);
    }
}
