<?php

namespace App\Http\Controllers\Cobros;

use App\Enums\MetodoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\MotivoRequest;
use App\Http\Requests\Cobros\PagoRequest;
use App\Models\Actividad;
use App\Models\Alumno;
use App\Models\Encargado;
use App\Models\Matricula;
use App\Models\Pago;
use App\Servicios\Cobros\CobrosPorAgregar;
use App\Servicios\Cobros\GeneradorCargos;
use App\Servicios\Cobros\RegistroPagos;
use App\Servicios\Cobros\Saldos;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pagos y recibos (administrador y caja). Un recibo puede cubrir varios cargos, también de
 * hermanos, y puede ser un abono. Se anula (solo administrador), no se borra.
 */
class PagoController extends Controller
{
    private const FILTROS = ['todos', 'vigentes', 'anulados'];

    private const ORDENES = ['numero' => 'id', 'fecha' => 'fecha_pago'];

    public function __construct(private readonly Saldos $saldos) {}

    public function index(Request $request)
    {
        $filtros = $this->filtrosExtra($request);

        return view('cobros.pagos.index', [
            'filtros' => $filtros,
            'metodos' => self::metodos(),
            'listado' => $this->listado($request, $filtros),
        ]);
    }

    public function buscar(Request $request)
    {
        return view('cobros.pagos._resultados', $this->listado($request, $this->filtrosExtra($request)));
    }

    /**
     * Registrar pago. Sin persona elegida: buscador de alumno o encargado.
     * Con persona: cargos con saldo de él y de sus hermanos (todos los años), del más antiguo al más reciente.
     */
    public function create(Request $request, CobrosPorAgregar $porAgregar)
    {
        $q = trim((string) $request->query('q', ''));
        $alumno = $request->filled('alumno') ? Alumno::find($request->integer('alumno')) : null;
        $encargado = $request->filled('encargado') ? Encargado::find($request->integer('encargado')) : null;

        if ($request->boolean('parcial')) { // ventana "Registrar pago" (fetch)
            return view('cobros.pagos._buscar', ['q' => $q] + $this->buscarPersonas($q));
        }
        if (! $alumno && ! $encargado) {
            return view('cobros.pagos.buscar', ['q' => $q] + $this->buscarPersonas($q));
        }

        // Encargados que pueden pagar y alumnos de la familia.
        $encargados = $encargado ? collect([$encargado]) : $alumno->encargados()->orderByDesc('es_principal')->get(['encargados.id', 'nombres', 'apellidos']);
        $encargadoIds = $encargados->pluck('id')->all();
        $alumnoIds = DB::table('alumno_encargados')->whereIn('encargado_id', $encargadoIds ?: [0])->pluck('alumno_id')
            ->when($alumno, fn ($c) => $c->push($alumno->id))->map(fn ($id) => (int) $id)->unique()->values()->all();
        $matriculaIds = DB::table('matriculas')->whereIn('alumno_id', $alumnoIds ?: [0])->pluck('id')->map(fn ($id) => (int) $id)->all();

        $cargos = $this->saldos->cargosConSaldo($matriculaIds);

        return view('cobros.pagos.create', [
            'alumno' => $alumno,
            'encargado' => $encargado,
            'encargados' => $encargados,
            'cargos' => $cargos,
            'porAgregar' => $porAgregar->para($matriculaIds),
            'metodos' => self::metodos(),
            'hoy' => Carbon::today()->toDateString(),
            // Sin caja abierta no se cobra: la pantalla pide abrirla.
            'turno' => app(\App\Servicios\Cobros\Caja::class)->abiertaDe($request->user()),
        ]);
    }

    public function store(PagoRequest $request, RegistroPagos $registro)
    {
        $pago = $registro->registrar($request->validated(), $request->user());

        return redirect()->route('pagos.show', $pago)->with('ok', "Recibo {$pago->numero_recibo} registrado.");
    }

    /**
     * Caja le agrega al alumno un cobro definido en Cobros del año (matrícula, papelería y mensualidades
     * que falten, o una actividad u otro cobro) con el precio que le corresponde, y vuelve a Registrar pago.
     */
    public function agregarCobro(Request $request, GeneradorCargos $generador)
    {
        $datos = $request->validate([
            'matricula_id' => ['required', 'integer', 'exists:matriculas,id'],
            'que' => ['required', 'in:fijos,actividad'],
            'actividad_id' => ['required_if:que,actividad', 'nullable', 'integer', 'exists:actividades,id'],
            'alumno' => ['nullable', 'integer'],
            'encargado' => ['nullable', 'integer'],
        ]);

        $matricula = Matricula::findOrFail($datos['matricula_id']);
        $r = $datos['que'] === 'fijos'
            ? $generador->paraMatricula($matricula)
            : $generador->paraActividad(Actividad::findOrFail($datos['actividad_id']), [$matricula->id]);

        $volver = array_filter(['alumno' => $datos['alumno'] ?? null, 'encargado' => $datos['encargado'] ?? null]) ?: ['alumno' => $matricula->alumno_id];
        $redir = redirect()->route('pagos.create', $volver)->with('ok', $r->creados ? $r->mensaje().' Ya puedes cobrarlo abajo.' : $r->mensaje());
        if ($r->avisos) {
            $redir->with('avisos_generacion', $r->avisos);
        }

        return $redir;
    }

    /** Recibo (imprimible). */
    public function show(Pago $pago)
    {
        $pago->load([
            'encargado:id,nombres,apellidos,documento',
            'registrador:id,nombre',
            'anulador:id,nombre',
            'detalles' => fn ($q) => $q->with(['cargo:id,matricula_id,concepto_id,descripcion,mes', 'cargo.concepto:id,nombre', 'cargo.matricula:id,alumno_id,seccion_id', 'cargo.matricula.alumno:id,codigo,nombres,apellidos', 'cargo.matricula.seccion:id,nombre,grado_id', 'cargo.matricula.seccion.grado:id,nombre']),
        ]);

        // Saldo que queda de cada cargo después de todos los pagos vigentes.
        $saldos = collect($this->saldos->saldosEnCentavos($pago->detalles->pluck('cargo_id')->all()))->map(fn ($c) => $c / 100);

        return view('cobros.pagos.show', [
            'pago' => $pago,
            'total' => $pago->detalles->sum(fn ($d) => (float) $d->monto_aplicado),
            'saldos' => $saldos,
        ]);
    }

    /** Anula el recibo (solo administrador). Los cargos recuperan su saldo: se calcula. */
    public function anular(MotivoRequest $request, Pago $pago, RegistroPagos $registro)
    {
        $registro->anular($pago, $request->user(), $request->motivo());

        return redirect()->route('pagos.show', $pago)->with('ok', "Se anuló el recibo {$pago->numero_recibo}. Los cargos recuperaron su saldo.");
    }

    /** @return array{metodo:string, desde:string, hasta:string} */
    private function filtrosExtra(Request $request): array
    {
        $metodo = (string) $request->query('metodo', '');
        $fecha = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($k)) ? (string) $request->query($k) : '';

        return [
            'metodo' => MetodoPago::tryFrom($metodo)?->value ?? '',
            'desde' => $fecha('desde'),
            'hasta' => $fecha('hasta'),
        ];
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, array $extra): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES, 25);
        $q = $l->q;

        $base = Pago::query()
            ->when($extra['metodo'] !== '', fn (Builder $b) => $b->where('metodo', $extra['metodo']))
            ->when($extra['desde'] !== '', fn (Builder $b) => $b->where('fecha_pago', '>=', $extra['desde']))
            ->when($extra['hasta'] !== '', fn (Builder $b) => $b->where('fecha_pago', '<=', $extra['hasta']))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('numero_recibo', 'like', '%'.$q.'%')
                ->orWhere('referencia', 'like', '%'.$q.'%')
                ->orWhereHas('encargado', fn (Builder $e) => $e->whereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ['%'.$q.'%']))
                ->orWhereExists(fn ($e) => $e->from('pago_detalles as d')
                    ->join('cargos as c', 'c.id', '=', 'd.cargo_id')
                    ->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
                    ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
                    ->whereColumn('d.pago_id', 'pagos.id')
                    ->where(fn ($x) => $x->whereRaw("CONCAT(al.nombres, ' ', al.apellidos) LIKE ?", ['%'.$q.'%'])->orWhere('al.codigo', 'like', '%'.$q.'%')))));

        $contadores = [
            'todos' => (clone $base)->count(),
            'vigentes' => (clone $base)->where('anulado', false)->count(),
            'anulados' => (clone $base)->where('anulado', true)->count(),
        ];

        $filtrada = (clone $base)
            ->when($l->f === 'vigentes', fn (Builder $b) => $b->where('anulado', false))
            ->when($l->f === 'anulados', fn (Builder $b) => $b->where('anulado', true));

        // Total cobrado (recibos vigentes del filtro), sumado en MySQL.
        $cobrado = (float) DB::table('pago_detalles as d')
            ->whereIn('d.pago_id', (clone $filtrada)->where('anulado', false)->select('id')->toBase())
            ->sum('d.monto_aplicado');

        $pagos = $filtrada
            ->with('encargado:id,nombres,apellidos')
            ->withSum('detalles as total', 'monto_aplicado')
            ->orderBy($l->columnaOrden('id'), $l->direccion('desc'))
            ->orderByDesc('id')
            ->paginate($l->per, ['id', 'numero_recibo', 'encargado_id', 'fecha_pago', 'metodo', 'referencia', 'anulado'])
            ->withQueryString();

        // Alumnos de cada recibo de la página (una consulta).
        $alumnos = DB::table('pago_detalles as d')
            ->join('cargos as c', 'c.id', '=', 'd.cargo_id')
            ->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
            ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
            ->whereIn('d.pago_id', $pagos->pluck('id')->all() ?: [0])
            ->distinct()
            ->get(['d.pago_id', 'al.nombres', 'al.apellidos'])
            ->groupBy('pago_id')
            ->map(fn (Collection $g) => $g->map(fn ($a) => "{$a->nombres} {$a->apellidos}")->implode(', '));

        return $l->datos(['pagos' => $pagos, 'contadores' => $contadores, 'cobrado' => $cobrado, 'alumnos' => $alumnos, 'extra' => $extra]);
    }

    /** @return array{alumnos: Collection, encargados: Collection} */
    private function buscarPersonas(string $q): array
    {
        if (mb_strlen($q) < 2) {
            return ['alumnos' => collect(), 'encargados' => collect()];
        }

        return [
            'alumnos' => Alumno::query()
                ->where(fn ($w) => $w->where('codigo', 'like', '%'.$q.'%')
                    ->orWhereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ['%'.$q.'%'])
                    ->orWhereRaw("CONCAT(apellidos, ' ', nombres) LIKE ?", ['%'.$q.'%']))
                ->orderBy('apellidos')->orderBy('nombres')->limit(15)
                ->get(['id', 'codigo', 'nombres', 'apellidos', 'activo']),
            'encargados' => Encargado::query()
                ->withCount('alumnos')
                ->where(fn ($w) => $w->whereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ['%'.$q.'%'])
                    ->orWhere('documento', 'like', '%'.$q.'%')
                    ->orWhere('telefono', 'like', '%'.$q.'%'))
                ->orderBy('apellidos')->orderBy('nombres')->limit(15)
                ->get(['id', 'nombres', 'apellidos', 'telefono']),
        ];
    }

    /** @return array<string, string> */
    private static function metodos(): array
    {
        return collect(MetodoPago::cases())->mapWithKeys(fn (MetodoPago $m) => [$m->value => $m->etiqueta()])->all();
    }
}
