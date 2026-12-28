<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Servicios\Cobros\Saldos;
use App\Servicios\Notas\CalculadoraNotas;
use App\Servicios\Portal\Familia;
use Illuminate\Http\Request;

/**
 * Portal de familias: Mis hijos, boletín y estado de cuenta.
 *
 * Regla 8: el encargado de la cuenta (usuarios.encargado_id) solo ve a los hijos vinculados con
 * acceso_en_linea. Todo se filtra en el servidor con App\Servicios\Portal\Familia; si una matrícula
 * no es de un hijo con acceso se responde 404, para no revelar que existe.
 */
class PortalController extends Controller
{
    public function __construct(private readonly Familia $familia) {}

    /** Mis hijos: una tarjeta por hijo con lo más importante del año. */
    public function index(Request $request)
    {
        $verCobros = (bool) config('portal.ver_cobros', true);
        $hijos = $this->familia->hijos($request->user()->encargado_id);
        $elegido = $hijos->firstWhere('id', (int) $request->query('hijo')) ?? $hijos->first();

        return view('portal.index', [
            'hijos' => $hijos,
            'elegido' => $elegido,
            'resumenes' => $hijos->isEmpty() ? [] : $this->familia->resumenes($hijos, $verCobros),
            'historial' => $hijos->isEmpty() ? [] : $this->familia->historial($hijos, $verCobros),
            'verCobros' => $verCobros,
        ]);
    }

    /** Boletín de un hijo en un año (solo cortes visibles para la familia). */
    public function boletin(Request $request, CalculadoraNotas $calculadora, int $matricula)
    {
        $encargadoId = $request->user()->encargado_id;
        $m = $this->familia->matriculaPermitida($encargadoId, $matricula) ?? abort(404);

        $hijo = $this->familia->hijos($encargadoId)->firstWhere('id', $m->alumno_id) ?? abort(404);
        $boletin = $calculadora->boletinParaFamilia($m);

        return view('portal.boletin', [
            'hijo' => $hijo,
            'matricula' => $hijo->matriculas->firstWhere('id', $m->id),
            'boletin' => $boletin,
            'niveles' => $this->familia->nivelesPorMateria(array_map(fn ($f) => $f->materiaId, $boletin->filas)),
            'verCobros' => (bool) config('portal.ver_cobros', true),
        ]);
    }

    /** Estado de cuenta de la familia (sin matrícula) o de un hijo en un año. */
    public function cuenta(Request $request, Saldos $saldos, ?int $matricula = null)
    {
        abort_unless((bool) config('portal.ver_cobros', true), 404);

        $encargadoId = $request->user()->encargado_id;
        $hijos = $this->familia->hijos($encargadoId);

        $elegida = null;
        if ($matricula !== null) {
            $m = $this->familia->matriculaPermitida($encargadoId, $matricula) ?? abort(404);
            $hijo = $hijos->firstWhere('id', $m->alumno_id) ?? abort(404);
            $elegida = $hijo->matriculas->firstWhere('id', $m->id);
            $ids = [$m->id];
        } else {
            $ids = $hijos->flatMap(fn ($h) => $h->matriculas->pluck('id'))->all();
        }

        return view('portal.cuenta', [
            'hijos' => $hijos,
            'hijo' => $hijo ?? null,
            'elegida' => $elegida,
            'principales' => $hijos->mapWithKeys(fn ($h) => [$h->id => $this->familia->matriculaPrincipal($h)]),
            'cargos' => $ids ? $saldos->cargosConSaldo($ids) : collect(),
            'totales' => $ids ? $saldos->totalGeneral($ids) : ['saldo' => 0.0, 'vencido' => 0.0, 'pagado' => 0.0, 'monto' => 0.0, 'descuento' => 0.0],
            'recibos' => $ids ? $this->familia->recibosRecientes($ids, (int) config('portal.recibos_recientes', 10)) : collect(),
        ]);
    }
}
