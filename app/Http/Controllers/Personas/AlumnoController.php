<?php

namespace App\Http\Controllers\Personas;

use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Personas\AlumnoRequest;
use App\Models\Alumno;
use App\Servicios\Personas\CodigoAlumno;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Models\Matricula;
use App\Servicios\Academico\PeriodoActual;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/**
 * Alumnos (solo administrador).
 *
 * Reglas (AGENTS.md, docs/reglas-de-negocio.md):
 *  - el alumno se registra una sola vez; cada año se le agrega una matrícula (equipo Matrícula);
 *  - antes de registrar, buscarlo por documento, código o apellido;
 *  - se desactiva, no se borra;
 *  - la foto va en almacenamiento privado; foto_ruta guarda solo la ruta.
 */
class AlumnoController extends Controller
{
    private const FILTROS = ['activos', 'inactivos', 'todos'];

    // Campo del encabezado => columna real.
    private const ORDENES = ['nombre' => 'alumnos.apellidos', 'codigo' => 'alumnos.codigo', 'grado' => 'g.orden'];

    private const DISCO = 'local';

    public function __construct(private readonly PeriodoActual $periodoActual, private readonly CodigoAlumno $codigos) {}

    public function index(Request $request)
    {
        return view('personas.alumnos.index', ['listado' => $this->listado($request)]);
    }

    /** Fragmento HTML de resultados (initListado). */
    public function buscar(Request $request)
    {
        return view('personas.alumnos._resultados', $this->listado($request));
    }

    /** Posibles coincidencias al registrar (fragmento que pide personas.js). */
    public function coincidencias(Request $request)
    {
        // Aviso de "Nuevo alumno": mismo apellido (3+ letras) o mismo documento. Vacío si nadie coincide.
        if ($request->boolean('aviso')) {
            $apellidos = trim((string) $request->query('apellidos', ''));
            $documento = trim((string) $request->query('documento', ''));
            $coincidencias = (mb_strlen($apellidos) < 3 && mb_strlen($documento) < 3) ? collect() : Alumno::query()
                ->select(['id', 'codigo', 'documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'activo'])
                ->where(fn (Builder $w) => $w
                    ->when(mb_strlen($apellidos) >= 3, fn (Builder $b) => $b->orWhere('apellidos', 'like', '%'.$apellidos.'%'))
                    ->when(mb_strlen($documento) >= 3, fn (Builder $b) => $b->orWhere('documento', $documento)))
                ->orderBy('apellidos')->orderBy('nombres')->limit(5)->get();

            return view('personas.alumnos._coincidencias_aviso', ['coincidencias' => $coincidencias]);
        }

        $q = trim((string) $request->query('q', ''));

        return view('personas.alumnos._coincidencias', ['q' => $q, 'coincidencias' => $this->buscarCoincidencias($q)]);
    }

    public function create(Request $request)
    {
        return view('personas.alumnos.form', [
            'alumno' => new Alumno,
            'sexos' => $this->sexos(),
            'codigoSiguiente' => $this->codigos->siguiente(), // referencia: el definitivo se toma al guardar
            'matricular' => $request->integer('matricular') ?: null, // viene de "Matricular": al guardar, sigue a la matrícula
        ]);
    }

    public function store(AlumnoRequest $request)
    {
        $alumno = new Alumno($request->datos());
        if ($request->hasFile('foto')) {
            $alumno->foto_ruta = $this->guardarFoto($request->file('foto'));
        }
        // Código automático (AL0000001…). Si otro registro tomó el mismo número a la vez, reintenta.
        for ($intento = 1; ; $intento++) {
            $alumno->codigo = $this->codigos->siguiente();
            try {
                $alumno->save();
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($intento >= 3 || ! str_contains($e->getMessage(), 'codigo')) {
                    throw $e;
                }
            }
        }

        $ok = "Se registró a {$alumno->nombres} {$alumno->apellidos} con el código {$alumno->codigo}.";
        if ($request->filled('matricular') && Route::has('matriculas.create')) {
            return redirect()->route('matriculas.create', ['alumno' => $alumno->id, 'periodo' => $request->integer('matricular')])->with('ok', $ok.' Ahora elige su sección.');
        }

        return redirect()->route('alumnos.show', $alumno)->with('ok', $ok);
    }

    /** Expediente: datos, encargados, historial de matrículas y accesos a notas y cuenta. */
    public function show(Alumno $alumno)
    {
        $alumno->load(['encargados' => fn ($q) => $q
            ->select('encargados.id', 'documento', 'nombres', 'apellidos', 'telefono', 'correo')
            ->orderByDesc('alumno_encargados.es_principal')->orderBy('apellidos')]);

        $matriculas = Matricula::query()
            ->select('matriculas.*')
            ->join('periodos_lectivos as p', 'p.id', '=', 'matriculas.periodo_id')
            ->where('matriculas.alumno_id', $alumno->id)
            ->with(['seccion:id,grado_id,nombre', 'seccion.grado:id,nombre', 'periodo:id,nombre'])
            ->orderByDesc('p.fecha_inicio')
            ->get();

        return view('personas.alumnos.show', [
            'alumno' => $alumno,
            'matriculas' => $matriculas,
            'periodo' => $this->periodoActual->obtener(),
        ]);
    }

    public function edit(Alumno $alumno)
    {
        return view('personas.alumnos.form', ['alumno' => $alumno, 'sexos' => $this->sexos(), 'q' => '', 'coincidencias' => collect()]);
    }

    public function update(AlumnoRequest $request, Alumno $alumno)
    {
        $alumno->fill($request->datos());
        $anterior = $alumno->foto_ruta;

        if ($request->hasFile('foto')) {
            $alumno->foto_ruta = $this->guardarFoto($request->file('foto'));
        } elseif ($request->boolean('quitar_foto')) {
            $alumno->foto_ruta = null;
        }

        $alumno->save();

        if ($anterior && $anterior !== $alumno->foto_ruta) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return redirect()->route('alumnos.show', $alumno)->with('ok', 'Se guardaron los cambios.');
    }

    /** Activa o desactiva (nunca borra: sus matrículas, notas y pagos se conservan). */
    public function estado(Request $request, Alumno $alumno)
    {
        $activo = $request->boolean('activo');
        $alumno->forceFill(['activo' => $activo])->save();

        return back()->with('ok', $activo ? "Se activó a {$alumno->nombres} {$alumno->apellidos}." : "Se desactivó a {$alumno->nombres} {$alumno->apellidos}. Su historial se conserva.");
    }

    /** Sirve la foto desde el almacenamiento privado (la ruta exige sesión y rol). */
    public function foto(Alumno $alumno)
    {
        $disco = Storage::disk(self::DISCO);
        abort_unless($alumno->foto_ruta && $disco->exists($alumno->foto_ruta), 404);

        return $disco->response($alumno->foto_ruta, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function guardarFoto(UploadedFile $foto): string
    {
        return $foto->store('alumnos', self::DISCO);
    }

    /** @return array<string, string> */
    private function sexos(): array
    {
        return collect(Sexo::cases())->mapWithKeys(fn (Sexo $s) => [$s->value => $s->etiqueta()])->all();
    }

    /** Hasta 8 alumnos que coinciden por documento, código, apellidos o nombres. */
    private function buscarCoincidencias(string $q)
    {
        if (mb_strlen($q) < 2) {
            return collect();
        }

        return Alumno::query()
            ->select(['id', 'codigo', 'documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'activo'])
            ->where(fn (Builder $w) => $this->filtroTexto($w, $q))
            ->orderBy('apellidos')->orderBy('nombres')
            ->limit(8)
            ->get();
    }

    private function filtroTexto(Builder $w, string $q, string $t = 'alumnos'): void
    {
        $like = '%'.$q.'%';
        $w->where("{$t}.documento", 'like', $like)
            ->orWhere("{$t}.codigo", 'like', $like)
            ->orWhere("{$t}.apellidos", 'like', $like)
            ->orWhere("{$t}.nombres", 'like', $like)
            ->orWhere(DB::raw("CONCAT({$t}.nombres, ' ', {$t}.apellidos)"), 'like', $like);
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);
        $periodo = $this->periodoActual->obtener();

        $base = Alumno::query()->when($l->q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $this->filtroTexto($w, $l->q)));

        $contadores = [
            'activos' => (clone $base)->where('activo', true)->count(),
            'inactivos' => (clone $base)->where('activo', false)->count(),
            'todos' => (clone $base)->count(),
        ];

        // Grado y sección del año en curso en la misma consulta (sin N+1).
        $alumnos = $base
            ->select([
                'alumnos.id', 'alumnos.codigo', 'alumnos.documento', 'alumnos.nombres', 'alumnos.apellidos',
                'alumnos.fecha_nacimiento', 'alumnos.activo', 'alumnos.foto_ruta',
                'g.nombre as grado_nombre', 's.nombre as seccion_nombre', 'm.estado as matricula_estado',
            ])
            ->leftJoin('matriculas as m', fn (JoinClause $j) => $j->on('m.alumno_id', '=', 'alumnos.id')->where('m.periodo_id', '=', $periodo?->id ?? 0))
            ->leftJoin('secciones as s', 's.id', '=', 'm.seccion_id')
            ->leftJoin('grados as g', 'g.id', '=', 's.grado_id')
            ->when($l->f === 'activos', fn (Builder $b) => $b->where('alumnos.activo', true))
            ->when($l->f === 'inactivos', fn (Builder $b) => $b->where('alumnos.activo', false))
            ->orderBy($l->columnaOrden('alumnos.apellidos'), $l->direccion())
            ->when($l->columnaOrden('') === 'g.orden', fn (Builder $b) => $b->orderBy('s.nombre', $l->direccion()))
            ->orderBy('alumnos.apellidos')->orderBy('alumnos.nombres')->orderBy('alumnos.id')
            ->paginate($l->per)
            ->withQueryString();

        return $l->datos(['alumnos' => $alumnos, 'contadores' => $contadores, 'periodo' => $periodo]);
    }
}
