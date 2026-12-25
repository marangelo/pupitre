<?php

namespace App\Http\Controllers\Notas;

use App\Enums\EstadoMatricula;
use App\Http\Controllers\Controller;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Servicios\Notas\CalculadoraNotas;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Boletines (administrador): de una matrícula y de toda una sección para imprimir
 * (una página por alumno). Se calculan al vuelo con CalculadoraNotas; nada se guarda.
 */
class BoletinController extends Controller
{
    private const FILTROS = ['activas', 'todas', 'retiradas'];

    private const ORDENES = ['alumno' => 'alumnos.apellidos', 'seccion' => 'secciones.nombre'];

    public function index(Request $request)
    {
        [$periodos, $periodo, $secciones, $seccion] = $this->contexto($request);

        return view('notas.boletines.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'secciones' => $secciones,
            'seccion' => $seccion,
            'listado' => $this->listado($request, $periodo, $seccion),
        ]);
    }

    /** Fragmento HTML de resultados (fetch). */
    public function buscar(Request $request)
    {
        [, $periodo, , $seccion] = $this->contexto($request);

        return view('notas.boletines._resultados', $this->listado($request, $periodo, $seccion));
    }

    public function show(Matricula $matricula, CalculadoraNotas $calculadora)
    {
        return view('notas.boletines.show', ['boletin' => $calculadora->boletinDeMatricula($matricula), 'matricula' => $matricula]);
    }

    /** Toda la sección, lista para imprimir: un boletín por página. */
    public function seccion(Seccion $seccion, CalculadoraNotas $calculadora)
    {
        $seccion->load(['grado:id,nombre', 'periodo:id,nombre,nota_minima']);

        return view('notas.boletines.seccion', ['seccion' => $seccion, 'boletines' => $calculadora->boletinesDeSeccion($seccion)]);
    }

    /** @return array{0:mixed,1:?PeriodoLectivo,2:mixed,3:?Seccion} */
    private function contexto(Request $request): array
    {
        $periodos = PeriodoLectivo::query()->orderByDesc('fecha_inicio')->get(['id', 'nombre', 'fecha_inicio']);
        $periodo = $periodos->firstWhere('id', (int) $request->query('periodo'))
            ?? $periodos->first(fn ($p) => $p->fecha_inicio->year === (int) now()->year)
            ?? $periodos->first();

        $secciones = $periodo
            ? Seccion::query()
                ->select('secciones.id', 'secciones.nombre', 'secciones.grado_id')
                ->join('grados', 'grados.id', '=', 'secciones.grado_id')
                ->where('secciones.periodo_id', $periodo->id)
                ->orderBy('grados.orden')->orderBy('secciones.nombre')
                ->with('grado:id,nombre')
                ->withCount(['matriculas as activas_count' => fn (Builder $q) => $q->where('estado', EstadoMatricula::Activa->value)])
                ->get()
            : collect();
        $seccion = $secciones->firstWhere('id', (int) $request->query('seccion'));

        return [$periodos, $periodo, $secciones, $seccion];
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, ?PeriodoLectivo $periodo, ?Seccion $seccion): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);
        $extra = ['periodo' => $periodo, 'seccion' => $seccion, 'matriculas' => null, 'contadores' => null];
        if (! $periodo) {
            return $l->datos($extra);
        }

        $base = Matricula::query()
            ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
            ->join('secciones', 'secciones.id', '=', 'matriculas.seccion_id')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->where('matriculas.periodo_id', $periodo->id)
            ->where('matriculas.estado', '!=', EstadoMatricula::Pendiente->value)
            ->when($seccion, fn (Builder $b) => $b->where('matriculas.seccion_id', $seccion->id))
            ->when($l->q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('alumnos.nombres', 'like', '%'.$l->q.'%')
                ->orWhere('alumnos.apellidos', 'like', '%'.$l->q.'%')
                ->orWhere('alumnos.codigo', 'like', '%'.$l->q.'%')));

        $extra['contadores'] = [
            'activas' => (clone $base)->where('matriculas.estado', EstadoMatricula::Activa->value)->count(),
            'todas' => (clone $base)->count(),
            'retiradas' => (clone $base)->where('matriculas.estado', EstadoMatricula::Retirada->value)->count(),
        ];

        $extra['matriculas'] = $base
            ->select('matriculas.id', 'matriculas.alumno_id', 'matriculas.seccion_id', 'matriculas.estado')
            ->when($l->f === 'activas', fn (Builder $b) => $b->where('matriculas.estado', EstadoMatricula::Activa->value))
            ->when($l->f === 'retiradas', fn (Builder $b) => $b->where('matriculas.estado', EstadoMatricula::Retirada->value))
            ->with(['alumno:id,codigo,nombres,apellidos', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre'])
            ->when($l->orden?->campo === 'seccion', fn (Builder $b) => $b->orderBy('grados.orden', $l->direccion()))
            ->orderBy($l->columnaOrden('alumnos.apellidos'), $l->direccion())
            ->orderBy('alumnos.nombres')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos($extra);
    }
}
