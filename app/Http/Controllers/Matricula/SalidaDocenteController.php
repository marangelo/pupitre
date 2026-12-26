<?php

namespace App\Http\Controllers\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\CerrarAsignacionRequest;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\SeccionGuia;
use App\Servicios\Matricula\Relevo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Un docente deja el colegio: se cierran a la vez todas sus asignaciones y guías vigentes.
 * La salida en su expediente (fecha_salida, activo = 0, usuario desactivado) se hace en Docentes.
 */
class SalidaDocenteController extends Controller
{
    public function create(Request $request)
    {
        $docente = $request->filled('docente')
            ? Docente::query()->select('id', 'nombres', 'apellidos', 'activo', 'fecha_salida')->find($request->integer('docente'))
            : null;

        $abiertas = fn ($q) => $q->where('docente_id', $docente?->id)
            ->where(fn ($w) => $w->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString()))
            ->orderBy('fecha_inicio');

        return view('matricula.asignaciones.salida', [
            'docente' => $docente,
            'docentes' => Docente::query()->orderBy('apellidos')->orderBy('nombres')->get(['id', 'nombres', 'apellidos'])
                ->mapWithKeys(fn (Docente $d) => [$d->id => "{$d->apellidos}, {$d->nombres}"])->all(),
            'asignaciones' => $docente ? $abiertas(Asignacion::query())->with('materia:id,nombre', 'seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre')->get() : collect(),
            'guias' => $docente ? $abiertas(SeccionGuia::query())->with('seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre')->get() : collect(),
            'rutaDocente' => $docente && Route::has('docentes.show') ? route('docentes.show', $docente->id) : null,
        ]);
    }

    public function store(CerrarAsignacionRequest $request, Relevo $relevo)
    {
        $docente = Docente::query()->findOrFail($request->integer('docente_id'));
        $r = $relevo->cerrarTodas($docente, $request->date('fecha_fin'), trim($request->input('motivo_fin')));

        return redirect()->route('asignaciones.salida', ['docente' => $docente->id])
            ->with('ok', "Se cerraron {$r['asignaciones']} ".($r['asignaciones'] === 1 ? 'asignación' : 'asignaciones')." y {$r['guias']} ".($r['guias'] === 1 ? 'guía' : 'guías').'.');
    }
}
