<?php

namespace App\Http\Controllers\Cobros;

use App\Enums\TipoConcepto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cobros\ConceptoRequest;
use App\Models\ConceptoCobro;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Catálogo de conceptos de cobro (solo administrador). Se borra solo si nada lo usa;
 * si ya tiene tarifas, precios o cargos, se desactiva.
 */
class ConceptoController extends Controller
{
    private const FILTROS = ['todos', 'activos', 'inactivos'];

    private const ORDENES = ['nombre' => 'nombre', 'tipo' => 'tipo'];

    /** Fragmento HTML del listado (se carga con fetch desde Conceptos y tarifas). */
    public function buscar(Request $request)
    {
        return view('cobros.tarifas._conceptos', self::listado($request));
    }

    /** @return array<string, mixed> */
    public static function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES, 10);

        $base = ConceptoCobro::query()->when($l->q !== '', fn (Builder $b) => $b->where('nombre', 'like', '%'.$l->q.'%'));

        $contadores = [
            'todos' => (clone $base)->count(),
            'activos' => (clone $base)->where('activo', true)->count(),
            'inactivos' => (clone $base)->where('activo', false)->count(),
        ];

        $conceptos = $base
            ->withCount(['tarifas', 'actividadCostos', 'cargos'])
            ->when($l->f === 'activos', fn (Builder $b) => $b->where('activo', true))
            ->when($l->f === 'inactivos', fn (Builder $b) => $b->where('activo', false))
            ->orderBy($l->columnaOrden('nombre'), $l->direccion())
            ->orderBy('id')
            ->paginate($l->per, ['id', 'nombre', 'tipo', 'activo'])
            ->withPath(route('conceptos.buscar'))
            ->withQueryString();

        return $l->datos(['conceptos' => $conceptos, 'contadores' => $contadores]);
    }

    public function create()
    {
        return view('cobros.conceptos.form', ['concepto' => new ConceptoCobro, 'tipos' => self::tipos()]);
    }

    public function store(ConceptoRequest $request)
    {
        $concepto = ConceptoCobro::create($request->datos());

        // Creado desde la ficha de una actividad: vuelve ahí para ponerle el precio.
        $actividad = $request->integer('volver_actividad');
        if ($actividad && \App\Models\Actividad::whereKey($actividad)->exists()) {
            return redirect()->route('actividades.show', $actividad)->with('ok', "Se creó «{$concepto->nombre}». Ahora ponle el precio.");
        }

        return redirect()->route('tarifas.index')->with('ok', "Se creó el concepto «{$concepto->nombre}».");
    }

    public function edit(ConceptoCobro $concepto)
    {
        return view('cobros.conceptos.form', ['concepto' => $concepto, 'tipos' => self::tipos(), 'enUso' => self::enUso($concepto)]);
    }

    public function update(ConceptoRequest $request, ConceptoCobro $concepto)
    {
        $datos = $request->datos();
        // El tipo decide qué cargos se generan: no se cambia si ya hay cargos con este concepto.
        if ($datos['tipo'] !== $concepto->tipo && $concepto->cargos()->exists()) {
            return back()->withInput()->withErrors(['tipo' => 'Ya hay cargos con este concepto: no se puede cambiar su tipo.']);
        }

        $concepto->update($datos);

        return redirect()->route('tarifas.index')->with('ok', "Se guardaron los cambios de «{$concepto->nombre}».");
    }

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

        return redirect()->route('tarifas.index')->with('ok', "Se borró el concepto «{$concepto->nombre}».");
    }

    private static function enUso(ConceptoCobro $concepto): bool
    {
        return $concepto->tarifas()->exists() || $concepto->actividadCostos()->exists() || $concepto->cargos()->exists();
    }

    /** @return array<string, string> */
    private static function tipos(): array
    {
        return collect(TipoConcepto::cases())->mapWithKeys(fn (TipoConcepto $t) => [$t->value => $t->etiqueta()])->all();
    }
}
