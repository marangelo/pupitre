<?php

namespace App\Http\Controllers\Cobros;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\CopiarTarifasRequest;
use App\Models\PeriodoLectivo;
use Illuminate\Support\Facades\DB;

/**
 * Copiar los precios fijos (tarifas) de un año a otro, desde Cobros del año. Solo administrador.
 * Cambiar una tarifa NO cambia los cargos ya generados (regla 7).
 */
class TarifaController extends Controller
{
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

        return redirect()->route('catalogo.index', ['periodo' => $destino->id])->with('ok', $copiadas
            ? "Se copiaron {$copiadas} tarifa(s) de {$origen->nombre} a {$destino->nombre}. Revisa los montos."
            : "{$destino->nombre} ya tenía todas las tarifas de {$origen->nombre}: no se copió nada.");
    }
}
