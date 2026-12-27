<?php

namespace App\Http\Controllers\Cobros;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\CobroRequest;
use App\Models\Actividad;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Servicios\Cobros\CatalogoCobros;
use Illuminate\Http\Request;

/**
 * "Cobros del año" (solo administrador): matrícula, papelería, mensualidad, actividades y otros
 * cobros con su precio, en una sola pantalla. Los cargos los genera caja al cobrar (o el
 * estado de cuenta); aquí solo se define qué se cobra y cuánto.
 */
class CatalogoController extends Controller
{
    use ConPeriodo;

    public function __construct(private readonly CatalogoCobros $catalogo) {}

    public function index(Request $request)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);
        $grados = Grado::query()->orderBy('orden')->get(['id', 'nombre']);

        return view('cobros.catalogo.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'grados' => $grados,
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

    private function guardar(CobroRequest $request, ?ConceptoCobro $concepto = null, ?Actividad $actividad = null)
    {
        $periodo = PeriodoLectivo::findOrFail($request->integer('periodo_id'));
        $mensaje = $this->catalogo->guardar($request->datos(), $periodo, $concepto, $actividad);

        return redirect()->route('catalogo.index', ['periodo' => $periodo->id])->with('ok', $mensaje);
    }
}
