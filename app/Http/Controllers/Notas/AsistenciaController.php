<?php

namespace App\Http\Controllers\Notas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notas\GuardarAsistenciaRequest;
use App\Models\AsistenciaCorte;
use App\Models\Corte;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Servicios\Notas\Cortes;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Asistencia por corte (totales que el docente guía saca de su control físico).
 * Supuesto por confirmar (docs/pendientes.md): la ingresa el docente guía, un registro por alumno y corte.
 */
class AsistenciaController extends Controller
{
    public function __construct(private readonly PermisosNotas $permisos, private readonly Cortes $cortes) {}

    public function index(Request $request)
    {
        $guias = $this->permisos->guiasVigentes($request->user())
            ->with(['seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre,orden', 'seccion.periodo:id,nombre'])
            ->get()
            ->sortBy(fn (SeccionGuia $g) => sprintf('%08d|%s', $g->seccion->grado->orden, $g->seccion->nombre))
            ->values();

        $guia = $guias->firstWhere('seccion_id', (int) $request->query('seccion')) ?? $guias->first();
        $seccion = $guia?->seccion;

        $cortes = $seccion ? $this->cortes->delPeriodo($seccion->periodo_id) : collect();
        $corte = $this->cortes->elegir($cortes, $request->query('corte'));

        $matriculas = collect();
        $registros = collect();
        if ($seccion && $corte) {
            $matriculas = Matricula::query()
                ->select('matriculas.id', 'matriculas.alumno_id')
                ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
                ->where('matriculas.seccion_id', $seccion->id)
                ->activas()
                ->orderBy('alumnos.apellidos')->orderBy('alumnos.nombres')
                ->with('alumno:id,codigo,nombres,apellidos')
                ->get();
            $registros = AsistenciaCorte::query()
                ->where('corte_id', $corte->id)
                ->whereIn('matricula_id', $matriculas->modelKeys())
                ->get()
                ->keyBy('matricula_id');
        }

        return view('notas.asistencia', [
            'guias' => $guias,
            'seccion' => $seccion,
            'cortes' => $cortes,
            'corte' => $corte,
            'matriculas' => $matriculas,
            'registros' => $registros,
            'bloqueado' => $corte && $corte->cerrado && config('notas.corte_cerrado_bloquea_asistencia', true),
        ]);
    }

    public function guardar(GuardarAsistenciaRequest $request, Seccion $seccion, Corte $corte)
    {
        $filas = $request->validated('filas', []);
        $usuario = $request->user();
        $guardadas = 0;

        DB::transaction(function () use ($filas, $corte, $usuario, &$guardadas) {
            foreach ($filas as $matriculaId => $f) {
                $vacia = $f['asistencia'] === null && $f['puntualidad'] === null && $f['inasistencias'] === null;
                if ($vacia) {
                    AsistenciaCorte::where('matricula_id', $matriculaId)->where('corte_id', $corte->id)->delete();

                    continue;
                }
                AsistenciaCorte::updateOrCreate(
                    ['matricula_id' => (int) $matriculaId, 'corte_id' => $corte->id],
                    [
                        'porcentaje_asistencia' => $f['asistencia'],
                        'porcentaje_puntualidad' => $f['puntualidad'],
                        'inasistencias' => (int) $f['inasistencias'],
                        'registrado_por' => $usuario->id,
                    ],
                );
                $guardadas++;
            }
        });

        return redirect()->route('asistencias.index', ['seccion' => $seccion->id, 'corte' => $corte->id])
            ->with('ok', "Se guardó la asistencia del corte {$corte->numero} ({$guardadas} ".($guardadas === 1 ? 'alumno' : 'alumnos').').');
    }
}
