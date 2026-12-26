<?php

namespace App\Http\Controllers\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\AsignarDocenteRequest;
use App\Http\Requests\Matricula\AsignarLoteRequest;
use App\Http\Requests\Matricula\CerrarAsignacionRequest;
use App\Http\Requests\Matricula\RelevoRequest;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Materia;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Servicios\Matricula\AniosLectivos;
use App\Servicios\Matricula\DocentesDeSeccion;
use App\Servicios\Matricula\Relevo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Docentes por sección (docs/reglas-de-negocio.md → Docentes): el docente se asigna a
 * sección + materia del plan del grado; un solo docente a la vez por materia y sección;
 * los relevos cierran el registro vigente y crean otro (no se sobrescribe).
 */
class AsignacionController extends Controller
{
    public function __construct(private readonly AniosLectivos $anios, private readonly DocentesDeSeccion $docentes) {}

    /** Sin ?seccion: resumen de las secciones del año. Con ?seccion: la grilla de materias. */
    public function index(Request $request)
    {
        $periodo = $this->anios->elegido($request->query('periodo'));
        $referencia = $periodo ? $this->anios->fechaReferencia($periodo) : now()->startOfDay();
        $secciones = $periodo ? $this->docentes->resumenDelAnio($periodo->id, $referencia) : collect();
        $seccion = $secciones->firstWhere('id', (int) $request->query('seccion'));

        return view('matricula.asignaciones.index', [
            'periodo' => $periodo,
            'periodos' => $this->anios->opciones(),
            'referencia' => $referencia,
            'secciones' => $secciones,
            'seccion' => $seccion,
            'plan' => $seccion ? $this->docentes->plan($seccion) : collect(),
            'actuales' => $seccion ? $this->docentes->actualesPorMateria($seccion, $referencia) : collect(),
            'guia' => $seccion ? $this->docentes->guiaActual($seccion, $referencia) : null,
            'docentesActivos' => self::opcionesDocentes(),
            'inicioSugerido' => $periodo ? self::inicioSugerido($periodo) : null,
        ]);
    }

    public function create(Request $request)
    {
        $seccion = Seccion::query()->with('grado:id,nombre', 'periodo:id,nombre,fecha_inicio,fecha_fin')->findOrFail($request->integer('seccion'));
        $materia = Materia::query()->select('id', 'codigo', 'nombre')->findOrFail($request->integer('materia'));

        return view('matricula.asignaciones.asignar', [
            'seccion' => $seccion,
            'materia' => $materia,
            'docentes' => self::opcionesDocentes(),
            'fechaInicio' => self::inicioSugerido($seccion->periodo),
        ]);
    }

    public function store(AsignarDocenteRequest $request, Relevo $relevo)
    {
        $d = $request->validated();
        $relevo->asignar($d['seccion_id'], $d['materia_id'], $d['docente_id'], $d['fecha_inicio'], $d['fecha_fin'] ?? null);

        return $this->volver(Seccion::query()->findOrFail($d['seccion_id']), 'Docente asignado.');
    }

    public function relevo(Asignacion $asignacion)
    {
        $asignacion->load('materia:id,nombre', 'docente:id,nombres,apellidos', 'seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre,fecha_inicio,fecha_fin');

        return view('matricula.asignaciones.relevo', [
            'registro' => $asignacion,
            'titulo' => 'Relevo de docente',
            'que' => $asignacion->materia->nombre,
            'accion' => route('asignaciones.relevar', $asignacion),
            'docentes' => self::opcionesDocentes(except: $asignacion->docente_id),
            'fecha' => self::inicioSugerido($asignacion->seccion->periodo, $asignacion->fecha_inicio->copy()->addDay()),
        ]);
    }

    public function relevar(RelevoRequest $request, Asignacion $asignacion, Relevo $relevo)
    {
        $relevo->relevar($asignacion, $request->integer('docente_id'), $request->date('fecha'), trim($request->input('motivo')));

        return $this->volver($asignacion->seccion()->firstOrFail(), 'Relevo registrado. El historial conserva al docente anterior.');
    }

    public function cerrar(Asignacion $asignacion)
    {
        $asignacion->load('materia:id,nombre', 'docente:id,nombres,apellidos', 'seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre');

        return view('matricula.asignaciones.cerrar', [
            'registro' => $asignacion,
            'titulo' => 'Cerrar asignación',
            'que' => $asignacion->materia->nombre,
            'accion' => route('asignaciones.cerrar.store', $asignacion),
        ]);
    }

    public function cerrarGuardar(CerrarAsignacionRequest $request, Asignacion $asignacion, Relevo $relevo)
    {
        $relevo->cerrar($asignacion, $request->date('fecha_fin'), trim($request->input('motivo_fin')));

        return $this->volver($asignacion->seccion()->firstOrFail(), 'Asignación cerrada. La materia queda sin docente desde el día siguiente.');
    }

    /** Historial completo de docentes (por materia y guías) de una sección. */
    public function historial(Seccion $seccion)
    {
        $seccion->load('grado:id,nombre', 'periodo:id,nombre');

        $asignaciones = Asignacion::query()
            ->select('asignaciones.*')
            ->join('materias', 'materias.id', '=', 'asignaciones.materia_id')
            ->where('asignaciones.seccion_id', $seccion->id)
            ->with('materia:id,nombre', 'docente:id,nombres,apellidos')
            ->orderBy('materias.orden_boletin')
            ->orderBy('materias.nombre')
            ->orderByDesc('asignaciones.fecha_inicio')
            ->get();

        $guias = SeccionGuia::query()->where('seccion_id', $seccion->id)->with('docente:id,nombres,apellidos')->orderByDesc('fecha_inicio')->get();

        return view('matricula.asignaciones.historial', compact('seccion', 'asignaciones', 'guias'));
    }

    /** Docentes activos para los selectores: [id => "Apellidos, Nombres"]. @return array<int, string> */
    public static function opcionesDocentes(?int $except = null): array
    {
        return Docente::query()
            ->where('activo', true)
            ->when($except, fn ($q) => $q->whereKeyNot($except))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get(['id', 'nombres', 'apellidos'])
            ->mapWithKeys(fn (Docente $d) => [$d->id => "{$d->apellidos}, {$d->nombres}"])
            ->all();
    }

    /** Hoy, o el inicio del año si aún no empieza (y nunca antes de $minimo). */
    public static function inicioSugerido(PeriodoLectivo $periodo, ?Carbon $minimo = null): string
    {
        $hoy = now()->startOfDay();
        // Si el año ya terminó (o no empezó), se sugiere su primer día: la asignación es para ese año.
        $fecha = $hoy->betweenIncluded($periodo->fecha_inicio, $periodo->fecha_fin) ? $hoy : $periodo->fecha_inicio->copy();
        if ($minimo) {
            $fecha = $fecha->max($minimo);
        }

        return $fecha->min($periodo->fecha_fin)->toDateString();
    }

    /** Varias materias de la sección a la vez (la grilla es un solo formulario). */
    public function lote(AsignarLoteRequest $request, Relevo $relevo)
    {
        $d = $request->validated();
        $n = $relevo->asignarVarias($d['seccion_id'], $d['docentes'], $d['fecha_inicio']);

        return $this->volver(Seccion::query()->findOrFail($d['seccion_id']), $n === 1 ? 'Se asignó 1 materia.' : "Se asignaron {$n} materias.");
    }

    private function volver(Seccion $seccion, string $mensaje)
    {
        return redirect()->route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id])->with('ok', $mensaje);
    }
}
