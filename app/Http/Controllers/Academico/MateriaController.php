<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\MateriaRequest;
use App\Models\Escala;
use App\Models\Materia;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Materias (tabla materias). En la misma pantalla se administran las escalas (EscalaController).
 * Una materia que ya está en un plan, con docentes o con evaluaciones no se borra.
 */
class MateriaController extends Controller
{
    private const FILTROS = ['todas', 'en_plan', 'sin_plan'];

    private const ORDENES = ['orden' => 'orden_boletin', 'codigo' => 'codigo', 'nombre' => 'nombre'];

    public function index(Request $request)
    {
        $escalas = Escala::query()
            ->with(['niveles' => fn ($n) => $n->orderByDesc('minimo')])
            ->withCount('materias')
            ->orderBy('nombre')
            ->get();

        return view('academico.materias.index', [
            'listado' => $this->listado($request),
            'escalas' => $escalas,
            'faltanEscalasColegio' => collect(array_keys(config('academico.escalas_colegio', [])))->diff($escalas->pluck('nombre'))->isNotEmpty(),
        ]);
    }

    public function buscar(Request $request)
    {
        return view('academico.materias._resultados', $this->listado($request));
    }

    public function create()
    {
        return view('academico.materias.form', [
            'materia' => new Materia(['orden_boletin' => (int) Materia::max('orden_boletin') + 1]),
            'escalas' => $this->escalas(),
        ]);
    }

    public function store(MateriaRequest $request)
    {
        $materia = Materia::create($request->validated());

        return redirect()->route('materias.index')->with('ok', "Se creó la materia {$materia->nombre}. Agrégala al plan de los grados que la llevan.");
    }

    public function edit(Materia $materia)
    {
        $materia->load(['grados' => fn ($g) => $g->select('grados.id', 'grados.nombre')->orderBy('orden')]);

        return view('academico.materias.form', ['materia' => $materia, 'escalas' => $this->escalas()]);
    }

    public function update(MateriaRequest $request, Materia $materia)
    {
        $materia->update($request->validated());

        return redirect()->route('materias.index')->with('ok', "Se guardaron los cambios de {$materia->nombre}.");
    }

    public function destroy(Materia $materia)
    {
        $materia->loadCount(['grados', 'asignaciones', 'evaluaciones']);
        if ($materia->grados_count) {
            return back()->with('aviso', "No se puede eliminar {$materia->nombre}: está en el plan de {$materia->grados_count} ".($materia->grados_count === 1 ? 'grado' : 'grados').'. Quítala del plan primero.');
        }
        if ($materia->asignaciones_count || $materia->evaluaciones_count) {
            return back()->with('aviso', "No se puede eliminar {$materia->nombre}: ya tiene docentes asignados o evaluaciones.");
        }

        DB::transaction(fn () => $materia->delete());

        return redirect()->route('materias.index')->with('ok', "Se eliminó la materia {$materia->nombre}.");
    }

    /** @return array<int, string> */
    private function escalas(): array
    {
        return Escala::orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);

        $base = Materia::query()->when($l->q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
            ->where('nombre', 'like', '%'.$l->q.'%')
            ->orWhere('codigo', 'like', '%'.$l->q.'%')));

        $contadores = [
            'todas' => (clone $base)->count(),
            'en_plan' => (clone $base)->has('grados')->count(),
            'sin_plan' => (clone $base)->doesntHave('grados')->count(),
        ];

        $materias = (clone $base)
            ->when($l->f === 'en_plan', fn (Builder $b) => $b->has('grados'))
            ->when($l->f === 'sin_plan', fn (Builder $b) => $b->doesntHave('grados'))
            ->with('escala:id,nombre')
            ->withCount('grados')
            ->orderBy($l->columnaOrden('orden_boletin'), $l->direccion())
            ->orderBy('nombre')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos(['materias' => $materias, 'contadores' => $contadores]);
    }
}
