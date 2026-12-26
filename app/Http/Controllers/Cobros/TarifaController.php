<?php

namespace App\Http\Controllers\Cobros;

use App\Enums\TipoConcepto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\CopiarTarifasRequest;
use App\Http\Requests\Cobros\TarifasRequest;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Tarifa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Conceptos y tarifas (solo administrador). Tarifas de matrícula, papelería y mensualidad por
 * grado y año. Cambiar una tarifa NO cambia los cargos ya generados (regla 7: el precio se copia al cargo).
 */
class TarifaController extends Controller
{
    use ConPeriodo;

    private const TIPOS = [TipoConcepto::Matricula, TipoConcepto::Papeleria, TipoConcepto::Mensualidad];

    public function index(Request $request)
    {
        $periodos = $this->periodos();
        $periodo = $this->periodoElegido($request, $periodos);

        $conceptos = $this->conceptosConTarifa();
        $grados = Grado::query()->orderBy('orden')->get(['id', 'nombre']);
        $tarifas = $periodo
            ? Tarifa::query()->where('periodo_id', $periodo->id)->get(['id', 'grado_id', 'concepto_id', 'monto'])
                ->keyBy(fn (Tarifa $t) => $t->grado_id.'-'.$t->concepto_id)
            : collect();

        return view('cobros.tarifas.index', [
            'periodos' => $periodos,
            'periodo' => $periodo,
            'conceptos' => $conceptos,
            'grados' => $grados,
            'tarifas' => $tarifas,
            'listado' => ConceptoController::listado($request),
        ]);
    }

    /** Guarda la tabla de tarifas del año: vacío borra la tarifa (los cargos ya generados no cambian). */
    public function guardar(TarifasRequest $request)
    {
        $periodo = PeriodoLectivo::findOrFail($request->integer('periodo_id'));
        $montos = $request->validated('montos', []);
        $conceptos = $this->conceptosConTarifa()->pluck('id')->all();
        $grados = Grado::query()->pluck('id')->all();

        $cambios = DB::transaction(function () use ($periodo, $montos, $conceptos, $grados) {
            $actuales = Tarifa::query()->where('periodo_id', $periodo->id)->get()->keyBy(fn (Tarifa $t) => $t->grado_id.'-'.$t->concepto_id);
            $cambios = 0;

            foreach ($grados as $gradoId) {
                foreach ($conceptos as $conceptoId) {
                    $valor = $montos[$gradoId][$conceptoId] ?? null;
                    $actual = $actuales->get($gradoId.'-'.$conceptoId);

                    if ($valor === null || $valor === '') {
                        if ($actual && array_key_exists($gradoId, $montos) && array_key_exists($conceptoId, $montos[$gradoId])) {
                            $actual->delete();
                            $cambios++;
                        }

                        continue;
                    }

                    $monto = number_format((float) $valor, 2, '.', '');
                    if ($actual) {
                        if ($actual->monto !== $monto) {
                            $actual->update(['monto' => $monto]);
                            $cambios++;
                        }
                    } else {
                        Tarifa::create(['concepto_id' => $conceptoId, 'periodo_id' => $periodo->id, 'grado_id' => $gradoId, 'monto' => $monto]);
                        $cambios++;
                    }
                }
            }

            return $cambios;
        });

        return redirect()->route('tarifas.index', ['periodo' => $periodo->id])->with('ok', $cambios
            ? "Se guardaron las tarifas de {$periodo->nombre}. Los cargos ya generados conservan su precio."
            : 'No había cambios que guardar.');
    }

    /** Copia las tarifas de un año a otro; las que ya existan en el destino no se tocan. */
    public function copiar(CopiarTarifasRequest $request)
    {
        $origen = PeriodoLectivo::findOrFail($request->integer('origen_id'));
        $destino = PeriodoLectivo::findOrFail($request->integer('destino_id'));

        // INSERT … SELECT en una sola consulta: no se traen las tarifas a PHP.
        $copiadas = DB::table('tarifas')->insertUsing(
            ['concepto_id', 'periodo_id', 'grado_id', 'monto'],
            DB::table('tarifas as t')
                ->selectRaw('t.concepto_id, ?, t.grado_id, t.monto', [$destino->id])
                ->where('t.periodo_id', $origen->id)
                ->whereNotExists(fn ($q) => $q->from('tarifas as d')
                    ->whereColumn('d.concepto_id', 't.concepto_id')
                    ->whereColumn('d.grado_id', 't.grado_id')
                    ->where('d.periodo_id', $destino->id)),
        );

        return redirect()->route('tarifas.index', ['periodo' => $destino->id])->with('ok', $copiadas
            ? "Se copiaron {$copiadas} tarifa(s) de {$origen->nombre} a {$destino->nombre}. Revisa los montos."
            : "{$destino->nombre} ya tenía todas las tarifas de {$origen->nombre}: no se copió nada.");
    }

    /** Conceptos activos que se cobran con tarifa (matrícula, papelería, mensualidad). */
    private function conceptosConTarifa()
    {
        return ConceptoCobro::query()
            ->where('activo', true)
            ->whereIn('tipo', array_map(fn (TipoConcepto $t) => $t->value, self::TIPOS))
            ->orderByRaw("FIELD(tipo, 'matricula', 'papeleria', 'mensualidad')")
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'tipo']);
    }
}
