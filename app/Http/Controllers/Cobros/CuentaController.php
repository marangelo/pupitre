<?php

namespace App\Http\Controllers\Cobros;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\DescuentoRequest;
use App\Http\Requests\Cobros\MotivoRequest;
use App\Models\Alumno;
use App\Models\Cargo;
use App\Models\Encargado;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Servicios\Cobros\AjustesCargo;
use App\Servicios\Cobros\GeneradorCargos;
use App\Servicios\Cobros\ResultadoGeneracion;
use App\Servicios\Cobros\Saldos;
use App\Support\Listado;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Estado de cuenta (administrador y caja): cargos con monto, descuento, pagado, saldo y estado,
 * por alumno o por familia (los hijos de un encargado). Los saldos se calculan en SQL (Saldos).
 * Descuento y anulación de cargos: solo administrador.
 */
class CuentaController extends Controller
{
    use ConPeriodo;

    private const FILTROS = ['todos', 'con_saldo', 'vencidos', 'al_dia'];

    private const ORDENES = ['alumno' => 'al.apellidos', 'saldo' => 'saldo', 'vencido' => 'vencido'];

    public function __construct(private readonly Saldos $saldos) {}

    public function index(Request $request)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);

        $secciones = $periodo ? Seccion::query()
            ->join('grados as g', 'g.id', '=', 'secciones.grado_id')
            ->where('secciones.periodo_id', $periodo->id)
            ->orderBy('g.orden')->orderBy('secciones.nombre')
            ->selectRaw("secciones.id, CONCAT(g.nombre, ' ', secciones.nombre) AS etiqueta")
            ->pluck('etiqueta', 'id')->all() : [];

        return view('cobros.cuentas.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'secciones' => $secciones,
            'morosidad' => $periodo ? $this->saldos->morosidadPorSeccion($periodo->id) : collect(),
            'listado' => $this->listado($request, $periodo?->id),
        ]);
    }

    public function buscar(Request $request)
    {
        return view('cobros.cuentas._resultados', $this->listado($request, $request->integer('periodo') ?: null));
    }

    /** Estado de cuenta de un alumno (una matrícula: la del año elegido o la más reciente). */
    public function alumno(Request $request, Alumno $alumno)
    {
        $alumno->load(['encargados:id,nombres,apellidos,telefono']);
        $matriculas = $alumno->matriculas()
            ->with(['periodo:id,nombre,fecha_inicio', 'seccion:id,nombre,grado_id', 'seccion.grado:id,nombre'])
            ->get(['id', 'alumno_id', 'seccion_id', 'periodo_id', 'estado'])
            ->sortByDesc(fn (Matricula $m) => $m->periodo->fecha_inicio)->values();

        $matricula = $matriculas->firstWhere('id', $request->integer('matricula')) ?? $matriculas->firstWhere('periodo_id', $request->integer('periodo')) ?? $matriculas->first();

        $cargos = $matricula ? $this->saldos->cargosDeMatricula($matricula->id) : collect();
        $recibos = $matricula ? DB::table('pago_detalles as d')
            ->join('pagos as p', 'p.id', '=', 'd.pago_id')
            ->join('cargos as c', 'c.id', '=', 'd.cargo_id')
            ->where('c.matricula_id', $matricula->id)
            ->groupBy('p.id', 'p.numero_recibo', 'p.fecha_pago', 'p.metodo', 'p.anulado')
            ->orderByDesc('p.fecha_pago')->orderByDesc('p.id')
            ->select('p.id', 'p.numero_recibo', 'p.fecha_pago', 'p.metodo', 'p.anulado')
            ->selectRaw('SUM(d.monto_aplicado) AS aplicado')
            ->get() : collect();

        return view('cobros.cuentas.alumno', [
            'alumno' => $alumno,
            'matriculas' => $matriculas,
            'matricula' => $matricula,
            'cargos' => $cargos,
            'totales' => $this->totales($cargos),
            'conPagos' => AjustesCargo::conPagosVigentes($cargos->pluck('id')->all()),
            'recibos' => $recibos,
            'esAdmin' => $request->user()->tieneRol('administrador'),
        ]);
    }

    /** Vista familiar: todos los hijos de un encargado en el año elegido. */
    public function encargado(Request $request, Encargado $encargado)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);

        $hijos = DB::table('alumno_encargados as ae')
            ->join('alumnos as al', 'al.id', '=', 'ae.alumno_id')
            ->leftJoin('matriculas as m', fn ($j) => $j->on('m.alumno_id', '=', 'al.id')->where('m.periodo_id', '=', $periodo?->id ?? 0))
            ->leftJoin('secciones as s', 's.id', '=', 'm.seccion_id')
            ->leftJoin('grados as g', 'g.id', '=', 's.grado_id')
            ->where('ae.encargado_id', $encargado->id)
            ->orderBy('al.apellidos')->orderBy('al.nombres')
            ->get(['al.id as alumno_id', 'al.codigo', 'al.nombres', 'al.apellidos', 'ae.parentesco', 'm.id as matricula_id', 'g.nombre as grado', 's.nombre as seccion']);

        $matriculaIds = $hijos->pluck('matricula_id')->filter()->map(fn ($id) => (int) $id)->values()->all();
        $cargos = $matriculaIds ? $this->saldos->consultaCargos($matriculaIds)->get() : collect();

        return view('cobros.cuentas.encargado', [
            'encargado' => $encargado,
            'periodos' => $periodos,
            'periodo' => $periodo,
            'hijos' => $hijos,
            'cargos' => $cargos->groupBy('matricula_id'),
            'totales' => $this->totales($cargos),
            'conPagos' => AjustesCargo::conPagosVigentes($cargos->pluck('id')->all()),
            'esAdmin' => $request->user()->tieneRol('administrador'),
        ]);
    }

    /** Genera matrícula, papelería y mensualidades que falten (idempotente). */
    public function generar(Matricula $matricula, GeneradorCargos $generador)
    {
        return $this->conResultado(back(), $generador->paraMatricula($matricula));
    }

    /** Genera los cargos que falten a todas las matrículas de una sección (solo administrador). */
    public function generarSeccion(Request $request, GeneradorCargos $generador)
    {
        $datos = $request->validate(['seccion_id' => ['required', 'integer', 'exists:secciones,id']], [
            'seccion_id.required' => 'Elige la sección.',
            'seccion_id.exists' => 'La sección no existe.',
        ]);

        return $this->conResultado(back(), $generador->paraSeccion(Seccion::findOrFail($datos['seccion_id'])));
    }

    public function descuento(DescuentoRequest $request, Cargo $cargo, AjustesCargo $ajustes)
    {
        $descuento = (string) $request->validated('descuento');
        $ajustes->aplicarDescuento($cargo, $descuento);

        return back()->with('ok', (float) $descuento > 0 ? 'Se aplicó el descuento de '.dinero($descuento).'.' : 'Se quitó el descuento.');
    }

    public function anular(MotivoRequest $request, Cargo $cargo, AjustesCargo $ajustes)
    {
        $ajustes->anular($cargo, $request->motivo());

        return back()->with('ok', 'Se anuló el cargo. Queda en el historial.');
    }

    private function conResultado($redir, ResultadoGeneracion $r)
    {
        $redir->with($r->creados > 0 || ! $r->avisos ? 'ok' : 'aviso', $r->mensaje());
        if ($r->avisos) {
            $redir->with('avisos_generacion', $r->avisos);
        }

        return $redir;
    }

    /** Totales de una lista de cargos ya calculados en SQL (sin anulados). @return array<string, float> */
    private function totales($cargos): array
    {
        $vigentes = $cargos->where('anulado', 0);

        return [
            'monto' => (float) $vigentes->sum('monto'),
            'descuento' => (float) $vigentes->sum('descuento'),
            'pagado' => (float) $vigentes->sum('pagado'),
            'saldo' => (float) $vigentes->sum('saldo'),
            'vencido' => (float) $vigentes->where('vencido', 1)->sum('saldo'),
        ];
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, ?int $periodoId): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES, 25);
        $q = $l->q;

        $base = DB::table('matriculas as m')
            ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
            ->join('secciones as s', 's.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 's.grado_id')
            ->leftJoinSub($this->saldos->consultaTotalesDePeriodo($periodoId ?? 0), 't', 't.matricula_id', '=', 'm.id')
            ->where('m.periodo_id', $periodoId ?? 0)
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('al.codigo', 'like', '%'.$q.'%')
                ->orWhereRaw("CONCAT(al.nombres, ' ', al.apellidos) LIKE ?", ['%'.$q.'%'])
                ->orWhereRaw("CONCAT(al.apellidos, ' ', al.nombres) LIKE ?", ['%'.$q.'%'])
                ->orWhereExists(fn (Builder $e) => $e->from('alumno_encargados as ae')
                    ->join('encargados as e', 'e.id', '=', 'ae.encargado_id')
                    ->whereColumn('ae.alumno_id', 'al.id')
                    ->where(fn (Builder $x) => $x->whereRaw("CONCAT(e.nombres, ' ', e.apellidos) LIKE ?", ['%'.$q.'%'])
                        ->orWhere('e.documento', 'like', '%'.$q.'%')
                        ->orWhere('e.telefono', 'like', '%'.$q.'%')))));

        $contadores = [
            'todos' => (clone $base)->count(),
            'con_saldo' => (clone $base)->where('t.saldo', '>', 0)->count(),
            'vencidos' => (clone $base)->where('t.vencido', '>', 0)->count(),
            'al_dia' => (clone $base)->where(fn (Builder $w) => $w->whereNull('t.saldo')->orWhere('t.saldo', '<=', 0))->count(),
        ];

        $filas = $base
            ->when($l->f === 'con_saldo', fn (Builder $b) => $b->where('t.saldo', '>', 0))
            ->when($l->f === 'vencidos', fn (Builder $b) => $b->where('t.vencido', '>', 0))
            ->when($l->f === 'al_dia', fn (Builder $b) => $b->where(fn (Builder $w) => $w->whereNull('t.saldo')->orWhere('t.saldo', '<=', 0)))
            ->select('m.id as matricula_id', 'm.estado', 'al.id as alumno_id', 'al.codigo', 'al.nombres', 'al.apellidos', 'g.nombre as grado', 's.nombre as seccion')
            ->selectRaw('COALESCE(t.monto - t.descuento, 0) AS cargado, COALESCE(t.pagado, 0) AS pagado, COALESCE(t.saldo, 0) AS saldo, COALESCE(t.vencido, 0) AS vencido')
            ->orderBy($l->columnaOrden('al.apellidos'), $l->direccion())
            ->orderBy('al.apellidos')->orderBy('al.nombres')
            ->paginate($l->per)
            ->withQueryString();

        // Encargados que coinciden con la búsqueda: acceso directo a la vista familiar.
        $encargados = $q !== '' && mb_strlen($q) >= 3 ? Encargado::query()
            ->where(fn ($w) => $w->whereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ['%'.$q.'%'])
                ->orWhere('documento', 'like', '%'.$q.'%')
                ->orWhere('telefono', 'like', '%'.$q.'%'))
            ->orderBy('apellidos')->limit(6)->get(['id', 'nombres', 'apellidos']) : collect();

        return $l->datos(['filas' => $filas, 'contadores' => $contadores, 'encargados' => $encargados, 'periodoId' => $periodoId]);
    }
}
