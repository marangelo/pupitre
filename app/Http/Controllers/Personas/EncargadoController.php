<?php

namespace App\Http\Controllers\Personas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Personas\EncargadoRequest;
use App\Models\Alumno;
use App\Models\Encargado;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Encargados: padres, madres o tutores (solo administrador).
 *
 * Un encargado solo verá en línea a los alumnos vinculados con acceso_en_linea (lo filtra
 * el portal en el servidor). Aquí se registra, se vincula y se le crea la cuenta.
 */
class EncargadoController extends Controller
{
    private const FILTROS = ['todos', 'con_cuenta', 'sin_cuenta'];

    private const ORDENES = ['nombre' => 'apellidos', 'alumnos' => 'alumnos_count'];

    public function index(Request $request)
    {
        return view('personas.encargados.index', ['listado' => $this->listado($request)]);
    }

    public function buscar(Request $request)
    {
        return view('personas.encargados._resultados', $this->listado($request));
    }

    /** Con ?alumno=ID el alta incluye el vínculo con ese alumno. */
    public function create(Request $request)
    {
        $alumno = $request->filled('alumno')
            ? Alumno::query()->select(['id', 'codigo', 'nombres', 'apellidos'])->find($request->integer('alumno'))
            : null;

        return view('personas.encargados.form', ['encargado' => new Encargado, 'alumno' => $alumno]);
    }

    public function store(EncargadoRequest $request)
    {
        $alumnoId = $request->validated('alumno_id');

        $encargado = DB::transaction(function () use ($request, $alumnoId) {
            $encargado = Encargado::create($request->datos());

            if ($alumnoId) {
                $encargado->alumnos()->attach($alumnoId, [
                    'parentesco' => $request->validated('parentesco'),
                    'es_principal' => $request->boolean('es_principal'),
                    'acceso_en_linea' => $request->boolean('acceso_en_linea', true),
                ]);
            }

            return $encargado;
        });

        $nombre = "{$encargado->nombres} {$encargado->apellidos}";

        return $alumnoId
            ? redirect()->route('alumnos.show', $alumnoId)->with('ok', "Se registró a {$nombre} y quedó vinculado.")
            : redirect()->route('encargados.show', $encargado)->with('ok', "Se registró a {$nombre}.");
    }

    public function show(Encargado $encargado)
    {
        $encargado->load([
            'usuario' => fn ($q) => $q->select(['id', 'nombre', 'correo', 'encargado_id', 'activo', 'debe_cambiar_contrasena', 'ultimo_acceso']),
            'alumnos' => fn ($q) => $q->select(['alumnos.id', 'codigo', 'nombres', 'apellidos', 'activo'])->orderBy('apellidos')->orderBy('nombres'),
        ]);

        return view('personas.encargados.show', [
            'encargado' => $encargado,
            'conAcceso' => $encargado->alumnos->filter(fn (Alumno $a) => $a->pivot->acceso_en_linea)->count(),
        ]);
    }

    public function edit(Encargado $encargado)
    {
        return view('personas.encargados.form', ['encargado' => $encargado, 'alumno' => null]);
    }

    public function update(EncargadoRequest $request, Encargado $encargado)
    {
        $encargado->update($request->datos());

        return redirect()->route('encargados.show', $encargado)->with('ok', 'Se guardaron los cambios.');
    }

    /** Solo se borra si no tiene alumnos, recibos ni cuenta (las llaves foráneas lo protegen). */
    public function destroy(Encargado $encargado)
    {
        $encargado->loadCount(['alumnos', 'pagos'])->load('usuario:id,encargado_id');

        $motivos = array_filter([
            $encargado->alumnos_count ? 'tiene alumnos vinculados' : null,
            $encargado->pagos_count ? 'tiene recibos registrados' : null,
            $encargado->usuario ? 'tiene una cuenta de acceso (desactívala en su lugar)' : null,
        ]);

        if ($motivos) {
            return back()->with('aviso', 'No se puede eliminar: '.implode(', ', $motivos).'.');
        }

        $nombre = "{$encargado->nombres} {$encargado->apellidos}";
        $encargado->delete();

        return redirect()->route('encargados.index')->with('ok', "Se eliminó a {$nombre}.");
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);

        $base = Encargado::query()->when($l->q !== '', function (Builder $b) use ($l) {
            $like = '%'.$l->q.'%';
            $b->where(fn (Builder $w) => $w
                ->where('documento', 'like', $like)
                ->orWhere('nombres', 'like', $like)
                ->orWhere('apellidos', 'like', $like)
                ->orWhere(DB::raw("CONCAT(nombres, ' ', apellidos)"), 'like', $like)
                ->orWhere('telefono', 'like', $like)
                ->orWhere('correo', 'like', $like));
        });

        $contadores = [
            'todos' => (clone $base)->count(),
            'con_cuenta' => (clone $base)->has('usuario')->count(),
            'sin_cuenta' => (clone $base)->doesntHave('usuario')->count(),
        ];

        $encargados = $base
            ->select(['id', 'documento', 'nombres', 'apellidos', 'telefono', 'correo'])
            ->withCount('alumnos')
            ->with('usuario:id,encargado_id,activo,debe_cambiar_contrasena')
            ->when($l->f === 'con_cuenta', fn (Builder $b) => $b->has('usuario'))
            ->when($l->f === 'sin_cuenta', fn (Builder $b) => $b->doesntHave('usuario'))
            ->orderBy($l->columnaOrden('apellidos'), $l->direccion())
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos(['encargados' => $encargados, 'contadores' => $contadores]);
    }
}
