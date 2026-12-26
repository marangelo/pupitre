<?php

namespace App\Http\Controllers\Cobros;

use App\Enums\EstadoMatricula;
use App\Enums\Sexo;
use App\Enums\TipoConcepto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\ActividadCostoRequest;
use App\Http\Requests\Cobros\ActividadRequest;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\Seccion;
use App\Servicios\Cobros\GeneradorCargos;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Actividades del año y sus precios (actividad_costos), solo administrador.
 * "Generar cargos" cobra a los participantes elegidos con el precio más específico.
 * La tabla de participantes no existe (pendiente: actividad_participantes).
 */
class ActividadController extends Controller
{
    use ConPeriodo;

    private const FILTROS = ['todas', 'obligatorias', 'opcionales'];

    private const ORDENES = ['nombre' => 'nombre', 'fecha' => 'fecha'];

    public function index(Request $request)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);

        return view('cobros.actividades.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'listado' => $this->listado($request, $periodo?->id),
        ]);
    }

    public function buscar(Request $request)
    {
        return view('cobros.actividades._resultados', $this->listado($request, $request->integer('periodo') ?: null));
    }

    public function create(Request $request)
    {
        $periodos = $this->periodos();
        $actividad = new Actividad(['periodo_id' => $this->periodoElegido($request, $periodos)?->id]);

        return view('cobros.actividades.form', ['actividad' => $actividad, 'periodos' => $periodos]);
    }

    public function store(ActividadRequest $request)
    {
        $actividad = Actividad::create($request->datos());

        return redirect()->route('actividades.show', $actividad)->with('ok', "Se creó «{$actividad->nombre}». Agrega sus precios.");
    }

    public function show(Actividad $actividad)
    {
        $actividad->load(['periodo:id,nombre', 'costos' => fn ($q) => $q->with(['concepto:id,nombre', 'grado:id,nombre,orden', 'seccion:id,nombre,grado_id', 'seccion.grado:id,nombre'])]);

        $resumen = DB::table('cargos')
            ->where('actividad_id', $actividad->id)
            ->where('anulado', 0)
            ->selectRaw('COUNT(*) AS cargos, COUNT(DISTINCT matricula_id) AS alumnos, COALESCE(SUM(monto - descuento), 0) AS total')
            ->first();

        return view('cobros.actividades.show', [
            'actividad' => $actividad,
            'costos' => $actividad->costos->sortBy(fn (ActividadCosto $c) => [$c->concepto->nombre, $c->seccion_id ? 0 : ($c->grado_id ? 1 : 2), $c->sexo?->value ?? 'z'])->values(),
            'resumen' => $resumen,
            'costo' => new ActividadCosto,
        ] + $this->opcionesCosto($actividad));
    }

    public function edit(Actividad $actividad)
    {
        return view('cobros.actividades.form', ['actividad' => $actividad, 'periodos' => $this->periodos()]);
    }

    public function update(ActividadRequest $request, Actividad $actividad)
    {
        $datos = $request->datos();
        if ($datos['periodo_id'] !== $actividad->periodo_id && ($actividad->cargos()->exists() || $actividad->costos()->whereNotNull('seccion_id')->exists())) {
            return back()->withInput()->withErrors(['periodo_id' => 'La actividad ya tiene cargos o precios por sección: no se puede cambiar de año.']);
        }

        $actividad->update($datos);

        return redirect()->route('actividades.show', $actividad)->with('ok', 'Se guardaron los cambios.');
    }

    /** Se borra solo si no tiene cargos (con sus precios). */
    public function destroy(Actividad $actividad)
    {
        if ($actividad->cargos()->exists()) {
            return back()->with('aviso', 'La actividad ya tiene cargos: no se puede borrar. Anula los cargos que no correspondan.');
        }

        DB::transaction(function () use ($actividad) {
            $actividad->costos()->delete();
            $actividad->delete();
        });

        return redirect()->route('actividades.index', ['periodo' => $actividad->periodo_id])->with('ok', "Se borró «{$actividad->nombre}».");
    }

    public function guardarCosto(ActividadCostoRequest $request, Actividad $actividad)
    {
        DB::transaction(function () use ($request, $actividad) {
            $datos = $request->datos();
            if ($request->filled('concepto_nuevo')) {
                $datos['concepto_id'] = ConceptoCobro::create(['nombre' => $request->input('concepto_nuevo'), 'tipo' => TipoConcepto::Actividad, 'activo' => true])->id;
            }
            $actividad->costos()->create($datos);
        });

        return redirect()->route('actividades.show', $actividad)->with('ok', 'Se agregó el precio.');
    }

    public function editarCosto(Actividad $actividad, ActividadCosto $costo)
    {
        $actividad->load('periodo:id,nombre');

        return view('cobros.actividades.costo', ['actividad' => $actividad, 'costo' => $costo] + $this->opcionesCosto($actividad));
    }

    /** Cambiar un precio no cambia los cargos ya generados (regla 7). */
    public function actualizarCosto(ActividadCostoRequest $request, Actividad $actividad, ActividadCosto $costo)
    {
        $costo->update($request->datos());

        return redirect()->route('actividades.show', $actividad)->with('ok', 'Se guardó el precio. Los cargos ya generados conservan el anterior.');
    }

    public function borrarCosto(Actividad $actividad, ActividadCosto $costo)
    {
        $costo->delete();

        return redirect()->route('actividades.show', $actividad)->with('ok', 'Se quitó el precio. Los cargos ya generados no cambian.');
    }

    /** Lista de matrículas del año para elegir participantes. */
    public function generar(Request $request, Actividad $actividad)
    {
        $actividad->load('periodo:id,nombre');
        $seccionId = $request->integer('seccion') ?: null;

        $secciones = Seccion::query()
            ->join('grados as g', 'g.id', '=', 'secciones.grado_id')
            ->where('secciones.periodo_id', $actividad->periodo_id)
            ->orderBy('g.orden')->orderBy('secciones.nombre')
            ->get(['secciones.id', 'secciones.nombre', 'g.nombre as grado']);

        $matriculas = DB::table('matriculas as m')
            ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
            ->join('secciones as s', 's.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 's.grado_id')
            ->leftJoin('cargos as c', fn ($j) => $j->on('c.matricula_id', '=', 'm.id')->where('c.actividad_id', '=', $actividad->id))
            ->where('m.periodo_id', $actividad->periodo_id)
            ->whereIn('m.estado', [EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value])
            ->when($seccionId, fn ($q) => $q->where('m.seccion_id', $seccionId))
            ->groupBy('m.id', 'al.codigo', 'al.apellidos', 'al.nombres', 'al.sexo', 'g.orden', 'g.nombre', 's.nombre')
            ->orderBy('g.orden')->orderBy('s.nombre')->orderBy('al.apellidos')->orderBy('al.nombres')
            ->select('m.id', 'al.codigo', 'al.apellidos', 'al.nombres', 'al.sexo', 'g.nombre as grado', 's.nombre as seccion')
            ->selectRaw('COUNT(c.id) AS cargos')
            ->get();

        return view('cobros.actividades.generar', [
            'actividad' => $actividad,
            'secciones' => $secciones,
            'seccionId' => $seccionId,
            'matriculas' => $matriculas,
            'tienePrecios' => $actividad->costos()->exists(),
        ]);
    }

    public function generarStore(Request $request, Actividad $actividad, GeneradorCargos $generador)
    {
        $datos = $request->validate([
            'matriculas' => ['required', 'array', 'min:1'],
            'matriculas.*' => ['integer'],
        ], [
            'matriculas.required' => 'Elige al menos un participante.',
            'matriculas.min' => 'Elige al menos un participante.',
        ]);

        $r = $generador->paraActividad($actividad, array_values(array_unique(array_map('intval', $datos['matriculas']))));

        $redir = redirect()->route('actividades.show', $actividad)->with('ok', $r->mensaje());
        if ($r->avisos) {
            $redir->with('avisos_generacion', $r->avisos);
        }

        return $redir;
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, ?int $periodoId): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES, 25);

        $base = Actividad::query()
            ->where('periodo_id', $periodoId ?? 0)
            ->when($l->q !== '', fn (Builder $b) => $b->where('nombre', 'like', '%'.$l->q.'%'));

        $contadores = [
            'todas' => (clone $base)->count(),
            'obligatorias' => (clone $base)->where('obligatoria', true)->count(),
            'opcionales' => (clone $base)->where('obligatoria', false)->count(),
        ];

        $actividades = $base
            ->withCount(['costos', 'cargos' => fn ($q) => $q->where('anulado', false)])
            ->when($l->f === 'obligatorias', fn (Builder $b) => $b->where('obligatoria', true))
            ->when($l->f === 'opcionales', fn (Builder $b) => $b->where('obligatoria', false))
            ->orderBy($l->columnaOrden('fecha'), $l->direccion())
            ->orderBy('nombre')
            ->paginate($l->per, ['id', 'nombre', 'descripcion', 'fecha', 'obligatoria'])
            ->withQueryString();

        return $l->datos(['actividades' => $actividades, 'contadores' => $contadores, 'periodoId' => $periodoId]);
    }

    /** @return array<string, mixed> */
    private function opcionesCosto(Actividad $actividad): array
    {
        return [
            'conceptos' => ConceptoCobro::query()->where('activo', true)
                ->whereIn('tipo', [TipoConcepto::Actividad->value, TipoConcepto::Otro->value])
                ->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'grados' => Grado::query()->orderBy('orden')->pluck('nombre', 'id')->all(),
            'secciones' => Seccion::query()
                ->join('grados as g', 'g.id', '=', 'secciones.grado_id')
                ->where('secciones.periodo_id', $actividad->periodo_id)
                ->orderBy('g.orden')->orderBy('secciones.nombre')
                ->selectRaw("secciones.id, CONCAT(g.nombre, ' ', secciones.nombre) AS etiqueta")
                ->pluck('etiqueta', 'id')->all(),
            'sexos' => collect(Sexo::cases())->mapWithKeys(fn (Sexo $s) => [$s->value => $s->etiqueta()])->all(),
        ];
    }
}
