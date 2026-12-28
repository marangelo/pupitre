<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\AbrirAnioRequest;
use App\Http\Requests\Academico\CalendarioRequest;
use App\Http\Requests\Academico\ComponentesRequest;
use App\Http\Requests\Academico\EstructuraRequest;
use App\Http\Requests\Academico\PeriodoRequest;
use App\Models\PeriodoLectivo;
use App\Servicios\Academico\AperturaAnio;
use App\Servicios\Academico\EstructuraAnio;
use App\Servicios\Academico\SeccionesDelAnio;
use App\Servicios\Academico\PeriodoActual;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Años lectivos (tabla periodos_lectivos) y, en su ficha, la estructura del año:
 * 2 semestres, 4 cortes y los componentes de nota. El cierre de cortes lo hace el módulo Notas.
 */
class PeriodoController extends Controller
{
    private const FILTROS = ['todos', 'en_curso', 'proximos', 'terminados'];

    private const ORDENES = ['nombre' => 'nombre', 'inicio' => 'fecha_inicio'];

    public function __construct(private readonly EstructuraAnio $estructura) {}

    public function index(Request $request, PeriodoActual $actual)
    {
        return view('academico.periodos.index', ['listado' => $this->listado($request), 'actual' => $actual->obtener()]);
    }

    public function buscar(Request $request)
    {
        return view('academico.periodos._resultados', $this->listado($request));
    }

    public function create()
    {
        $anio = (int) (PeriodoLectivo::max(DB::raw('year(fecha_inicio)')) ?: now()->year) + 1;
        $periodo = new PeriodoLectivo(['nombre' => (string) $anio, 'nota_minima' => config('academico.nota_minima', 60)]);

        return view('academico.periodos.form', ['periodo' => $periodo]);
    }

    public function store(PeriodoRequest $request)
    {
        $periodo = PeriodoLectivo::create($request->validated());
        // La sección de cada grado se abre con el año (config academico.abrir_seccion_por_grado).
        $secciones = config('academico.abrir_seccion_por_grado') ? app(SeccionesDelAnio::class)->crearFaltantes($periodo) : 0;
        $extra = $secciones ? " Se abrió la sección de cada grado ({$secciones})." : '';

        return redirect()->route('periodos.show', $periodo)->with('ok', "Se creó el año {$periodo->nombre}.{$extra} Ahora crea su estructura: semestres, cortes y componentes.");
    }

    /** Abrir año: el siguiente a partir del más reciente, en una sola pantalla (App\Servicios\Academico\AperturaAnio). */
    public function abrir(Request $request, AperturaAnio $apertura)
    {
        $origen = $request->filled('desde') ? PeriodoLectivo::findOrFail($request->integer('desde')) : $apertura->origenSugerido();
        if (! $origen) {
            return redirect()->route('periodos.create')->with('aviso', 'Aún no hay un año con calendario del cual partir: crea el primero.');
        }

        return view('academico.periodos.abrir', [
            'origen' => $origen,
            'p' => $apertura->propuesta($origen),
            'anios' => PeriodoLectivo::whereHas('semestres')->orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
        ]);
    }

    public function abrirGuardar(AbrirAnioRequest $request, AperturaAnio $apertura)
    {
        $origen = PeriodoLectivo::findOrFail($request->integer('origen_id'));
        $r = $apertura->abrir($origen, $request->datos());

        $partes = array_filter([
            "{$r['secciones']} secciones",
            $r['clases'] ? "{$r['clases']} clases" : null,
            "{$r['guias']} guías",
            $r['tarifas'] ? 'los precios' : null,
            $r['actividades'] ? "{$r['actividades']} ".($r['actividades'] === 1 ? 'actividad' : 'actividades') : null,
            $r['alumnos'] ? "{$r['alumnos']} alumnos reinscritos" : null,
        ]);

        return redirect()->route('periodos.show', $r['periodo'])
            ->with('ok', "Se abrió {$r['periodo']->nombre} con ".implode(', ', $partes).'.');
    }

    public function show(PeriodoLectivo $periodo)
    {
        $periodo->loadCount(['secciones', 'matriculas']);
        $semestres = $periodo->semestres()->with(['cortes' => fn ($c) => $c->orderBy('numero')])->orderBy('numero')->get();
        $componentes = $periodo->componentesNota()->withCount('evaluaciones')->orderByDesc('porcentaje')->orderBy('nombre')->get();

        return view('academico.periodos.show', [
            'periodo' => $periodo,
            'semestres' => $semestres,
            'cortes' => $semestres->flatMap->cortes->keyBy('numero'),
            'componentes' => $componentes,
            'sugerencia' => $this->estructura->fechasSugeridas($periodo),
        ]);
    }

    public function edit(PeriodoLectivo $periodo)
    {
        return view('academico.periodos.form', ['periodo' => $periodo]);
    }

    public function update(PeriodoRequest $request, PeriodoLectivo $periodo)
    {
        $periodo->update($request->validated());

        return redirect()->route('periodos.show', $periodo)->with('ok', "Se guardaron los cambios del año {$periodo->nombre}.");
    }

    /** Solo si nada cuelga del año (secciones, tarifas, actividades). Se lleva su estructura vacía. */
    public function destroy(PeriodoLectivo $periodo)
    {
        $periodo->loadCount(['secciones', 'tarifas', 'actividades']);
        if ($periodo->secciones_count || $periodo->tarifas_count || $periodo->actividades_count) {
            return back()->with('aviso', "No se puede eliminar el año {$periodo->nombre}: ya tiene secciones, tarifas o actividades.");
        }

        DB::transaction(function () use ($periodo) {
            $semestres = $periodo->semestres()->pluck('id');
            DB::table('cortes')->whereIn('semestre_id', $semestres)->delete();
            DB::table('semestres')->whereIn('id', $semestres)->delete();
            $periodo->componentesNota()->delete();
            $periodo->delete();
        });

        return redirect()->route('periodos.index')->with('ok', "Se eliminó el año {$periodo->nombre}.");
    }

    /** Asistente: crea 2 semestres + 4 cortes (+ componentes si no hay). */
    public function estructura(EstructuraRequest $request, PeriodoLectivo $periodo)
    {
        $this->estructura->crear($periodo, $request->semestres(), $request->cortes(), $request->componentes());

        return redirect()->route('periodos.show', $periodo)->with('ok', "Listo: el año {$periodo->nombre} ya tiene sus 2 semestres y 4 cortes.");
    }

    public function calendario(CalendarioRequest $request, PeriodoLectivo $periodo)
    {
        $this->estructura->actualizarCalendario($periodo, $request->semestres(), $request->cortes());

        return redirect()->route('periodos.show', $periodo)->with('ok', 'Se guardaron las fechas de semestres y cortes.');
    }

    public function componentes(ComponentesRequest $request, PeriodoLectivo $periodo)
    {
        $this->estructura->guardarComponentes($periodo, $request->componentes());

        return redirect()->to(route('periodos.show', $periodo).'#componentes')->with('ok', 'Se guardaron los componentes de nota.');
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES, 10);
        $hoy = now()->toDateString();

        $base = PeriodoLectivo::query()->when($l->q !== '', fn (Builder $b) => $b->where('nombre', 'like', '%'.$l->q.'%'));
        $filtro = fn (Builder $b, string $f) => match ($f) {
            'en_curso' => $b->where('fecha_inicio', '<=', $hoy)->where('fecha_fin', '>=', $hoy),
            'proximos' => $b->where('fecha_inicio', '>', $hoy),
            'terminados' => $b->where('fecha_fin', '<', $hoy),
            default => $b,
        };

        $contadores = (clone $base)->toBase()->selectRaw(
            'count(*) as todos, sum(fecha_inicio <= ? and fecha_fin >= ?) as en_curso, sum(fecha_inicio > ?) as proximos, sum(fecha_fin < ?) as terminados',
            [$hoy, $hoy, $hoy, $hoy],
        )->first();

        $periodos = $filtro(clone $base, $l->f)
            ->withCount(['secciones', 'semestres', 'componentesNota'])
            ->orderBy($l->columnaOrden('fecha_inicio'), $l->direccion($l->orden ? 'asc' : 'desc'))
            ->orderByDesc('id')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos([
            'periodos' => $periodos,
            'contadores' => collect((array) $contadores)->map(fn ($n) => (int) $n)->all(),
        ]);
    }
}
