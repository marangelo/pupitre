<?php

namespace App\Http\Controllers\Personas;

use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Personas\DocenteRequest;
use App\Http\Requests\Personas\SalidaDocenteRequest;
use App\Models\Docente;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

/**
 * Docentes (solo administrador).
 *
 * Reglas: se desactivan, no se borran. Si deja el colegio: fecha_salida, activo = 0 y se
 * desactiva su usuario. Sus asignaciones vigentes las cierra el equipo Matrícula
 * (relevos: se pone fecha_fin, no se sobrescribe); aquí solo se avisa cuántas tiene.
 */
class DocenteController extends Controller
{
    private const DISCO = 'local';

    private const FILTROS = ['activos', 'retirados', 'todos'];

    private const ORDENES = ['nombre' => 'apellidos', 'ingreso' => 'fecha_ingreso', 'asignaciones' => 'asignaciones_vigentes'];

    public function index(Request $request)
    {
        return view('personas.docentes.index', ['listado' => $this->listado($request)]);
    }

    public function buscar(Request $request)
    {
        return view('personas.docentes._resultados', $this->listado($request));
    }

    public function create()
    {
        return view('personas.docentes.form', ['docente' => new Docente, 'sexos' => $this->sexos()]);
    }

    public function store(DocenteRequest $request)
    {
        $docente = new Docente($request->datos());
        if ($request->hasFile('foto')) {
            $docente->foto_ruta = $request->file('foto')->store('docentes', self::DISCO);
        }
        $docente->save();

        return redirect()->route('docentes.show', $docente)->with('ok', "Se registró a {$docente->nombres} {$docente->apellidos}.");
    }

    /** Ficha: datos, cuenta y lo que imparte hoy (solo lectura). */
    public function show(Docente $docente)
    {
        $docente->load([
            'usuario' => fn ($q) => $q->select(['id', 'nombre', 'correo', 'docente_id', 'activo', 'debe_cambiar_contrasena', 'ultimo_acceso']),
            'asignaciones' => fn ($q) => $q->vigentes()
                ->select(['id', 'seccion_id', 'materia_id', 'docente_id', 'fecha_inicio'])
                ->with(['seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre,orden', 'seccion.periodo:id,nombre', 'materia:id,nombre'])
                ->orderBy('fecha_inicio'),
            'guias' => fn ($q) => $q->vigentes()
                ->select(['id', 'seccion_id', 'docente_id', 'fecha_inicio'])
                ->with(['seccion:id,grado_id,periodo_id,nombre', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre']),
        ]);

        return view('personas.docentes.show', ['docente' => $docente]);
    }

    public function edit(Docente $docente)
    {
        return view('personas.docentes.form', ['docente' => $docente, 'sexos' => $this->sexos()]);
    }

    public function update(DocenteRequest $request, Docente $docente)
    {
        $docente->fill($request->datos());
        $anterior = $docente->foto_ruta;
        if ($request->hasFile('foto')) {
            $docente->foto_ruta = $request->file('foto')->store('docentes', self::DISCO);
        } elseif ($request->boolean('quitar_foto')) {
            $docente->foto_ruta = null;
        }
        $docente->save();

        if ($anterior && $anterior !== $docente->foto_ruta) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return redirect()->route('docentes.show', $docente)->with('ok', 'Se guardaron los cambios.');
    }

    /** Foto en almacenamiento privado: solo con sesión de administrador (la ruta está en ese grupo). */
    public function foto(Docente $docente)
    {
        $disco = Storage::disk(self::DISCO);
        abort_unless($docente->foto_ruta && $disco->exists($docente->foto_ruta), 404);

        return $disco->response($docente->foto_ruta, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Deja el colegio: fecha de salida, inactivo y su cuenta desactivada, todo junto. */
    public function salida(SalidaDocenteRequest $request, Docente $docente)
    {
        if (! $docente->activo) {
            return back()->with('aviso', 'Ya tiene registrada la salida.');
        }

        DB::transaction(function () use ($docente, $request) {
            $docente->forceFill(['fecha_salida' => $request->validated('fecha_salida'), 'activo' => false])->save();
            $docente->usuario()->update(['activo' => false]);
        });

        $vigentes = $docente->asignaciones()->vigentes()->count();
        $mensaje = "Se registró la salida de {$docente->nombres} {$docente->apellidos}. Su cuenta quedó desactivada.";

        return redirect()->route('docentes.show', $docente)->with(
            $vigentes ? 'aviso' : 'ok',
            $vigentes ? $mensaje." Aún tiene {$vigentes} asignación(es) vigente(s): ciérralas en Docentes por sección." : $mensaje,
        );
    }

    /** Vuelve al colegio: se borra la salida. La cuenta se reactiva aparte (desde su ficha). */
    public function reincorporar(Docente $docente)
    {
        $docente->forceFill(['fecha_salida' => null, 'activo' => true])->save();

        return back()->with('ok', "{$docente->nombres} {$docente->apellidos} vuelve a estar activo.");
    }

    /** @return array<string, string> */
    private function sexos(): array
    {
        return collect(Sexo::cases())->mapWithKeys(fn (Sexo $s) => [$s->value => $s->etiqueta()])->all();
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);

        $base = Docente::query()->when($l->q !== '', function (Builder $b) use ($l) {
            $like = '%'.$l->q.'%';
            $b->where(fn (Builder $w) => $w
                ->where('documento', 'like', $like)
                ->orWhere('nombres', 'like', $like)
                ->orWhere('apellidos', 'like', $like)
                ->orWhere(DB::raw("CONCAT(nombres, ' ', apellidos)"), 'like', $like)
                ->orWhere('especialidad', 'like', $like)
                ->orWhere('correo', 'like', $like));
        });

        $contadores = [
            'activos' => (clone $base)->where('activo', true)->count(),
            'retirados' => (clone $base)->where('activo', false)->count(),
            'todos' => (clone $base)->count(),
        ];

        $docentes = $base
            ->select(['id', 'documento', 'nombres', 'apellidos', 'especialidad', 'telefono', 'correo', 'fecha_ingreso', 'fecha_salida', 'activo', 'foto_ruta'])
            ->withCount(['asignaciones as asignaciones_vigentes' => fn (Builder $q) => $q->vigentes()])
            ->with('usuario:id,docente_id,activo')
            ->when($l->f === 'activos', fn (Builder $b) => $b->where('activo', true))
            ->when($l->f === 'retirados', fn (Builder $b) => $b->where('activo', false))
            ->orderBy($l->columnaOrden('apellidos'), $l->direccion())
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos(['docentes' => $docentes, 'contadores' => $contadores]);
    }
}
