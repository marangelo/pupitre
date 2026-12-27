<?php

namespace App\Http\Controllers\Cobros;

use App\Http\Controllers\Controller;
use App\Models\ConceptoCobro;
use Illuminate\Http\Request;

/**
 * Activar, desactivar o borrar un concepto, desde Cobros del año (solo administrador). Se borra solo
 * si nada lo usa; si ya tiene tarifas, precios o cargos, se desactiva.
 */
class ConceptoController extends Controller
{
    /** Activa o desactiva. Un concepto inactivo no genera cargos nuevos. */
    public function estado(Request $request, ConceptoCobro $concepto)
    {
        $concepto->update(['activo' => $request->boolean('activo')]);

        return back()->with('ok', $concepto->activo ? "Se activó «{$concepto->nombre}»." : "Se desactivó «{$concepto->nombre}». Ya no genera cargos nuevos.");
    }

    /** Borra solo si nada lo usa. */
    public function destroy(ConceptoCobro $concepto)
    {
        if (self::enUso($concepto)) {
            return back()->with('aviso', "«{$concepto->nombre}» ya tiene tarifas, precios o cargos: desactívalo en lugar de borrarlo.");
        }

        $concepto->delete();

        return redirect()->route('catalogo.index')->with('ok', "Se borró el concepto «{$concepto->nombre}».");
    }

    private static function enUso(ConceptoCobro $concepto): bool
    {
        return $concepto->tarifas()->exists() || $concepto->actividadCostos()->exists() || $concepto->cargos()->exists();
    }
}
