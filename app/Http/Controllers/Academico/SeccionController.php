<?php

namespace App\Http\Controllers\Academico;

use App\Enums\EstadoMatricula;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\SeccionRequest;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Servicios\Academico\PeriodoActual;
use App\Servicios\Academico\SeccionesDelAnio;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Secciones de cada grado por año (tabla secciones). Matriculados/cupo con withCount (sin traer filas).
 * Una sección con matrículas, docentes, guías, evaluaciones o precios no se borra.
 */
class SeccionController extends Controller
{
    private const FILTROS = ['todas', 'con_cupo', 'llenas'];

    private const ORDENES = ['grado' => 'grado', 'nombre' => 'nombre', 'cupo' => 'cupo_maximo'];

    public function __construct(private readonly PeriodoActual $actual, private readonly SeccionesDelAnio $delAnio) {}

    public function index(Request $request)
    {
        $periodo = $this->periodo($request);

        return view('academico.secciones.index', [
            'periodo' => $periodo,
            'periodos' => $this->periodos(),
            'listado' => $periodo ? $this->listado($request, $periodo) : null,
            'sinSeccion' => $periodo ? $this->delAnio->gradosSinSeccion($periodo) : [],
            'limite' => SeccionesDelAnio::limite(),
            'grados' => $periodo ? $this->grados() : [],
        ]);
    }

    /** Abre la sección de los grados que aún no la tienen en el año (p. ej. un grado agregado después). */
    public function abrirFaltantes(Request $request)
    {
        $periodo = PeriodoLectivo::findOrFail($request->integer('periodo'));
        $n = $this->delAnio->crearFaltantes($periodo);

        return redirect()->route('secciones.index', ['periodo' => $periodo->id])
            ->with($n ? 'ok' : 'aviso', $n ? "Se abrió la sección de {$n} ".($n === 1 ? 'grado' : 'grados')." en {$periodo->nombre}." : 'Todos los grados ya tienen su sección.');
    }

    public function buscar(Request $request)
    {
        $periodo = $this->periodo($request);
        abort_unless($periodo, 404);

        return view('academico.secciones._resultados', $this->listado($request, $periodo));
    }

    public function create(Request $request)
    {
        $periodo = $this->periodo($request);
        if (! $periodo) {
            return redirect()->route('periodos.create')->with('aviso', 'Primero crea el año lectivo.');
        }

        return view('academico.secciones.form', [
            'seccion' => new Seccion(['periodo_id' => $periodo->id, 'grado_id' => $request->integer('grado') ?: null, 'cupo_maximo' => config('academico.cupo_sugerido', 30)]),
            'periodos' => $this->periodos(),
            'grados' => $this->grados(),
            'matriculados' => 0,
        ]);
    }

    public function store(SeccionRequest $request)
    {
        $seccion = Seccion::create($request->validated());
        $seccion->load('grado:id,nombre', 'periodo:id,nombre');

        return redirect()->route('secciones.index', ['periodo' => $seccion->periodo_id])
            ->with('ok', "Se creó {$seccion->nombreCompleto()} en {$seccion->periodo->nombre}.");
    }

    public function edit(Seccion $seccion)
    {
        return view('academico.secciones.form', [
            'seccion' => $seccion,
            'periodos' => $this->periodos(),
            'grados' => $this->grados(),
            'matriculados' => $seccion->matriculadosQueOcupanCupo(),
        ]);
    }

    public function update(SeccionRequest $request, Seccion $seccion)
    {
        $seccion->update($request->validated());
        $seccion->load('grado:id,nombre');

        return redirect()->route('secciones.index', ['periodo' => $seccion->periodo_id])
            ->with('ok', "Se guardaron los cambios de {$seccion->nombreCompleto()}.");
    }

    public function destroy(Seccion $seccion)
    {
        $seccion->load('grado:id,nombre')->loadCount(['matriculas', 'asignaciones', 'guias', 'evaluaciones', 'actividadCostos']);
        $volver = redirect()->route('secciones.index', ['periodo' => $seccion->periodo_id]);

        if ($seccion->matriculas_count) {
            return $volver->with('aviso', "No se puede eliminar {$seccion->nombreCompleto()}: tiene {$seccion->matriculas_count} ".($seccion->matriculas_count === 1 ? 'matrícula' : 'matrículas').'.');
        }
        if ($seccion->asignaciones_count || $seccion->guias_count || $seccion->evaluaciones_count || $seccion->actividad_costos_count) {
            return $volver->with('aviso', "No se puede eliminar {$seccion->nombreCompleto()}: ya tiene docentes, evaluaciones o precios de actividades.");
        }

        DB::transaction(fn () => $seccion->delete());

        return $volver->with('ok', "Se eliminó {$seccion->nombreCompleto()}.");
    }

    /** Año elegido (?periodo=) o el vigente. */
    private function periodo(Request $request): ?PeriodoLectivo
    {
        $id = $request->integer('periodo');

        return ($id ? PeriodoLectivo::find($id) : null) ?? $this->actual->obtener();
    }

    /** @return array<int, string> */
    private function periodos(): array
    {
        return PeriodoLectivo::orderByDesc('fecha_inicio')->pluck('nombre', 'id')->all();
    }

    /** @return array<int, string> */
    private function grados(): array
    {
        return Grado::orderBy('orden')->pluck('nombre', 'id')->all();
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, PeriodoLectivo $periodo): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);

        // Matriculados que ocupan cupo, como subconsulta SQL (sirve para filtrar y contar sin traer filas).
        $ocupados = '(select count(*) from matriculas m where m.seccion_id = secciones.id and m.estado <> ?)';
        $retirada = EstadoMatricula::Retirada->value;

        $base = Seccion::query()
            ->where('secciones.periodo_id', $periodo->id)
            ->when($l->q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('secciones.nombre', 'like', '%'.$l->q.'%')
                ->orWhereHas('grado', fn (Builder $g) => $g->where('nombre', 'like', '%'.$l->q.'%'))));

        $contadores = (clone $base)->toBase()->selectRaw(
            "count(*) as todas, coalesce(sum({$ocupados} < secciones.cupo_maximo), 0) as con_cupo, coalesce(sum({$ocupados} >= secciones.cupo_maximo), 0) as llenas",
            [$retirada, $retirada],
        )->first();

        $orden = $l->columnaOrden('grado');
        $secciones = (clone $base)
            ->when($l->f === 'con_cupo', fn (Builder $b) => $b->whereRaw("{$ocupados} < secciones.cupo_maximo", [$retirada]))
            ->when($l->f === 'llenas', fn (Builder $b) => $b->whereRaw("{$ocupados} >= secciones.cupo_maximo", [$retirada]))
            ->with('grado:id,nombre,orden')
            ->conMatriculados()
            ->when($orden === 'grado',
                fn (Builder $b) => $b->orderBy(Grado::select('orden')->whereColumn('grados.id', 'secciones.grado_id'), $l->direccion()),
                fn (Builder $b) => $b->orderBy($orden, $l->direccion()))
            ->orderBy('secciones.nombre')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos([
            'secciones' => $secciones,
            'contadores' => collect((array) $contadores)->map(fn ($n) => (int) $n)->all(),
            'periodo' => $periodo,
        ]);
    }
}
