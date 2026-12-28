<?php

namespace App\Http\Controllers\Cobros;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\CobroRequest;
use App\Models\Actividad;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Servicios\Cobros\CatalogoCobros;
use App\Servicios\Cobros\MatriculaAnticipada;
use Illuminate\Http\Request;

/**
 * "Cobros del año" (solo administrador): matrícula, papelería, mensualidad, actividades y otros
 * cobros con su precio, en una sola pantalla. Los cargos los genera caja al cobrar (o el
 * estado de cuenta); aquí solo se define qué se cobra y cuánto.
 */
class CatalogoController extends Controller
{
    use ConPeriodo;

    public function __construct(private readonly CatalogoCobros $catalogo, private readonly MatriculaAnticipada $anticipada) {}

    public function index(Request $request)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);
        $grados = Grado::query()->orderBy('orden')->get(['id', 'nombre']);

        return view('cobros.catalogo.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'grados' => $grados,
            'anticipada' => $periodo ? $this->anticipada($periodo) : null,
        ] + ($periodo ? $this->catalogo->delPeriodo($periodo, $grados) : ['fijos' => collect(), 'actividades' => collect(), 'inactivos' => collect()]));
    }

    public function store(CobroRequest $request)
    {
        return $this->guardar($request);
    }

    public function updateConcepto(CobroRequest $request, ConceptoCobro $concepto)
    {
        return $this->guardar($request, $concepto);
    }

    public function updateActividad(CobroRequest $request, Actividad $actividad)
    {
        if ($actividad->periodo_id !== $request->integer('periodo_id')) {
            return back()->withInput()->withErrors(['nombre' => 'Este cobro es de otro año lectivo.']);
        }

        return $this->guardar($request, null, $actividad);
    }

    /** Precio de la matrícula del año siguiente, cobrada por adelantado en este año. */
    public function guardarAnticipada(Request $request)
    {
        $periodo = PeriodoLectivo::findOrFail($request->integer('periodo_id'));
        $datos = $request->validateWithBag('anticipada', [
            'monto_anticipada' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ], [
            'monto_anticipada.required' => 'Escribe el precio.',
            'monto_anticipada.numeric' => 'Escribe solo el número, por ejemplo 1600.',
            'monto_anticipada.gt' => 'El precio debe ser mayor que cero.',
        ]);
        if (MatriculaAnticipada::haySiguiente($periodo)) {
            return back()->withErrors(['monto_anticipada' => 'El año siguiente ya está abierto: cobra la matrícula en ese año.'], 'anticipada');
        }

        $this->anticipada->guardar($periodo, number_format((float) $datos['monto_anticipada'], 2, '.', ''));

        return redirect()->route('catalogo.index', ['periodo' => $periodo->id])
            ->with('ok', 'Listo: caja ya puede cobrar la matrícula de '.MatriculaAnticipada::siguiente($periodo).' por adelantado.');
    }

    /** @return array{siguiente:string, abierto:bool, actividad:?Actividad, monto:?float, cargos:int, pagadas:int} */
    private function anticipada(PeriodoLectivo $periodo): array
    {
        $actividad = $this->anticipada->de($periodo);
        $monto = $actividad?->costos()->whereNull('grado_id')->value('monto');

        return [
            'siguiente' => MatriculaAnticipada::siguiente($periodo),
            'abierto' => MatriculaAnticipada::haySiguiente($periodo),
            'actividad' => $actividad,
            'monto' => $monto !== null ? (float) $monto : null,
        ] + $this->anticipada->resumen($periodo);
    }

    private function guardar(CobroRequest $request, ?ConceptoCobro $concepto = null, ?Actividad $actividad = null)
    {
        $periodo = PeriodoLectivo::findOrFail($request->integer('periodo_id'));
        $mensaje = $this->catalogo->guardar($request->datos(), $periodo, $concepto, $actividad);

        return redirect()->route('catalogo.index', ['periodo' => $periodo->id])->with('ok', $mensaje);
    }
}
