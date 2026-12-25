<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\GradoRequest;
use App\Http\Requests\Academico\PlanRequest;
use App\Models\Grado;
use App\Models\Materia;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Grados (tabla grados) y su plan de estudio (tabla grado_materias).
 * Un grado con secciones, tarifas o precios de actividades no se borra.
 */
class GradoController extends Controller
{
    private const FILTROS = ['todos', 'con_plan', 'sin_plan'];

    private const ORDENES = ['orden' => 'orden', 'nombre' => 'nombre'];

    public function index(Request $request)
    {
        return view('academico.grados.index', ['listado' => $this->listado($request)]);
    }

    public function buscar(Request $request)
    {
        return view('academico.grados._resultados', $this->listado($request));
    }

    public function create()
    {
        return view('academico.grados.form', ['grado' => new Grado(['orden' => (int) Grado::max('orden') + 1])]);
    }

    public function store(GradoRequest $request)
    {
        $grado = Grado::create($request->validated());

        return redirect()->route('grados.edit', $grado)->with('ok', "Se creó {$grado->nombre}. Marca las materias de su plan de estudio.");
    }

    public function edit(Grado $grado)
    {
        $grado->loadCount('secciones');

        return view('academico.grados.form', [
            'grado' => $grado,
            'materias' => Materia::query()->with('escala:id,nombre')->orderBy('orden_boletin')->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'escala_id', 'orden_boletin']),
            'enPlan' => $grado->materias()->pluck('materias.id')->all(),
        ]);
    }

    public function update(GradoRequest $request, Grado $grado)
    {
        $grado->update($request->validated());

        return redirect()->route('grados.index')->with('ok', "Se guardaron los cambios de {$grado->nombre}.");
    }

    public function plan(PlanRequest $request, Grado $grado)
    {
        $cambios = DB::transaction(fn () => $grado->materias()->sync($request->materias()));
        $n = count($request->materias());

        $texto = $cambios['attached'] || $cambios['detached']
            ? "Plan de {$grado->nombre} guardado: {$n} ".($n === 1 ? 'materia' : 'materias').'.'
            : 'El plan no cambió.';

        return redirect()->to(route('grados.edit', $grado).'#plan')->with('ok', $texto);
    }

    public function destroy(Grado $grado)
    {
        $grado->loadCount(['secciones', 'tarifas', 'actividadCostos']);
        if ($grado->secciones_count) {
            return back()->with('aviso', "No se puede eliminar {$grado->nombre}: tiene {$grado->secciones_count} ".($grado->secciones_count === 1 ? 'sección' : 'secciones').'.');
        }
        if ($grado->tarifas_count || $grado->actividad_costos_count) {
            return back()->with('aviso', "No se puede eliminar {$grado->nombre}: tiene tarifas o precios de actividades.");
        }

        DB::transaction(function () use ($grado) {
            $grado->materias()->detach();
            $grado->delete();
        });

        return redirect()->route('grados.index')->with('ok', "Se eliminó {$grado->nombre}.");
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);

        $base = Grado::query()->when($l->q !== '', fn (Builder $b) => $b->where('nombre', 'like', '%'.$l->q.'%'));

        $contadores = [
            'todos' => (clone $base)->count(),
            'con_plan' => (clone $base)->has('materias')->count(),
            'sin_plan' => (clone $base)->doesntHave('materias')->count(),
        ];

        $grados = (clone $base)
            ->when($l->f === 'con_plan', fn (Builder $b) => $b->has('materias'))
            ->when($l->f === 'sin_plan', fn (Builder $b) => $b->doesntHave('materias'))
            ->withCount(['materias', 'secciones'])
            ->orderBy($l->columnaOrden('orden'), $l->direccion())
            ->orderBy('id')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos(['grados' => $grados, 'contadores' => $contadores]);
    }
}
