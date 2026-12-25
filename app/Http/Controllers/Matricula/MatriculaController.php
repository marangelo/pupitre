<?php

namespace App\Http\Controllers\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\ActualizarMatriculaRequest;
use App\Http\Requests\Matricula\CambiarSeccionRequest;
use App\Http\Requests\Matricula\GuardarMatriculaRequest;
use App\Http\Requests\Matricula\RetirarMatriculaRequest;
use App\Models\Alumno;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Servicios\Matricula\AniosLectivos;
use App\Servicios\Matricula\Cupos;
use App\Support\Listado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PDOException;

/**
 * Matrículas por año (docs/reglas-de-negocio.md → Matrícula).
 *
 *  - Un alumno tiene una sola matrícula por año, en una sección del año; no se supera el cupo.
 *  - Retiro: estado retirada con fecha y motivo (las mensualidades se anulan en Cobros).
 *  - Regreso en el mismo año: se reactiva la misma matrícula, se vacía la fecha de retiro y la
 *    salida queda anotada en observaciones.
 */
class MatriculaController extends Controller
{
    private const FILTROS = ['todas', 'pendiente', 'activa', 'retirada', 'finalizada'];

    private const ORDENES = ['alumno' => 'alumnos.apellidos', 'seccion' => 'grados.orden', 'fecha' => 'matriculas.fecha_matricula'];

    public function __construct(private readonly AniosLectivos $anios, private readonly Cupos $cupos) {}

    public function index(Request $request)
    {
        $periodo = $this->anios->elegido($request->query('periodo'));
        $secciones = $periodo ? $this->cupos->delAnio($periodo->id) : collect();
        $seccionId = $secciones->firstWhere('id', (int) $request->query('seccion'))?->id;

        return view('matricula.matriculas.index', [
            'periodo' => $periodo,
            'periodos' => $this->anios->opciones(),
            'secciones' => $secciones,
            'seccionId' => $seccionId,
            'listado' => $this->listado($request, $periodo, $seccionId),
        ]);
    }

    /** Fragmento de resultados (fetch de initListado). */
    public function buscar(Request $request)
    {
        $periodo = $this->anios->elegido($request->query('periodo'));
        $seccionId = $request->integer('seccion') ?: null;

        return view('matricula.matriculas._resultados', $this->listado($request, $periodo, $seccionId));
    }

    /** Sin ?alumno: buscar primero al alumno (documento, código o apellido). Con ?alumno: el formulario. */
    public function create(Request $request)
    {
        $alumno = $request->filled('alumno')
            ? Alumno::query()->with(['matriculas' => fn ($q) => $q->with('periodo:id,nombre,fecha_inicio', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre')])->find($request->integer('alumno'))
            : null;

        if (! $alumno) {
            return $this->buscarAlumno($request);
        }

        $periodo = $this->anios->elegido($request->query('periodo'));
        $existente = $periodo ? $alumno->matriculas->firstWhere('periodo_id', $periodo->id) : null;
        [$tipo, $porque] = $periodo ? $this->tipoSugerido($alumno, $periodo) : [TipoIngreso::Nuevo, null];

        return view('matricula.matriculas.form', [
            'matricula' => new Matricula([
                'alumno_id' => $alumno->id,
                'fecha_matricula' => now()->toDateString(),
                'tipo' => $tipo,
                'estado' => EstadoMatricula::tryFrom((string) config('matricula.estado_inicial')) ?? EstadoMatricula::Activa,
            ]),
            'alumno' => $alumno,
            'periodo' => $periodo,
            'periodos' => $this->anios->opciones(),
            'secciones' => $periodo ? $this->cupos->delAnio($periodo->id) : collect(),
            'existente' => $existente,
            'porque' => $porque,
        ]);
    }

    public function store(GuardarMatriculaRequest $request)
    {
        $datos = $request->validated();
        $seccion = Seccion::query()->select('id', 'periodo_id')->findOrFail($datos['seccion_id']);

        try {
            $matricula = DB::transaction(function () use ($datos, $seccion) {
                $this->cupos->asegurar($seccion->id);

                return Matricula::create([
                    ...$datos,
                    'periodo_id' => $seccion->periodo_id,
                    'colegio_procedencia' => $datos['colegio_procedencia'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            // Dos administradores a la vez: el índice único (alumno_id, periodo_id) lo frena.
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->withErrors(['seccion_id' => 'El alumno ya tiene matrícula en ese año.']);
            }
            throw $e;
        }

        return redirect()->route('matriculas.show', $matricula)->with('ok', 'Matrícula registrada.');
    }

    public function show(Matricula $matricula)
    {
        $matricula->load('alumno:id,codigo,documento,nombres,apellidos,fecha_nacimiento,activo', 'periodo:id,nombre,fecha_inicio,fecha_fin', 'seccion:id,grado_id,nombre,cupo_maximo', 'seccion.grado:id,nombre');

        return view('matricula.matriculas.show', [
            'matricula' => $matricula,
            'secciones' => $this->cupos->delAnio($matricula->periodo_id),
            'rutaCobros' => Route::has('cuentas.index') ? route('cuentas.index', ['alumno' => $matricula->alumno_id]) : null,
            'rutaAlumno' => Route::has('alumnos.show') ? route('alumnos.show', $matricula->alumno_id) : null,
        ]);
    }

    public function edit(Matricula $matricula)
    {
        $matricula->load('alumno:id,codigo,nombres,apellidos', 'periodo:id,nombre', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre');

        return view('matricula.matriculas.editar', ['matricula' => $matricula]);
    }

    public function update(ActualizarMatriculaRequest $request, Matricula $matricula)
    {
        $datos = $request->validated();
        if ($datos['tipo'] !== TipoIngreso::Traslado->value && blank($datos['colegio_procedencia'] ?? null)) {
            $datos['colegio_procedencia'] = null;
        }

        $matricula->update($datos);

        return redirect()->route('matriculas.show', $matricula)->with('ok', 'Se guardaron los cambios de la matrícula.');
    }

    /** Otra sección del mismo año (misma matrícula), respetando el cupo. */
    public function cambiarSeccion(CambiarSeccionRequest $request, Matricula $matricula)
    {
        $seccionId = $request->integer('seccion_id');

        DB::transaction(function () use ($matricula, $seccionId) {
            $this->cupos->asegurar($seccionId);
            $matricula->update(['seccion_id' => $seccionId]);
        });

        $nombre = Cupos::nombre(Seccion::query()->with('grado:id,nombre')->findOrFail($seccionId));

        return redirect()->route('matriculas.show', $matricula)->with('ok', "Cambió a la sección {$nombre}. Las notas ya registradas se conservan.");
    }

    public function retirar(RetirarMatriculaRequest $request, Matricula $matricula)
    {
        $matricula->update([
            'estado' => EstadoMatricula::Retirada,
            'fecha_retiro' => $request->date('fecha_retiro')->toDateString(),
            'motivo_retiro' => $request->string('motivo_retiro')->trim()->toString(),
        ]);

        return redirect()->route('matriculas.show', $matricula)
            ->with('ok', 'Matrícula retirada. Anula en Cobros las mensualidades que ya no correspondan.');
    }

    /** Regreso en el mismo año: activa, sin fecha de retiro y con la salida anotada en observaciones. */
    public function reactivar(Matricula $matricula)
    {
        if ($matricula->estado !== EstadoMatricula::Retirada) {
            return back()->with('aviso', 'Solo se reactiva una matrícula retirada.');
        }

        DB::transaction(function () use ($matricula) {
            $this->cupos->asegurar($matricula->seccion_id, campo: 'reactivar');

            $nota = 'Retirada el '.$matricula->fecha_retiro?->format('d/m/Y')
                .($matricula->motivo_retiro ? " ({$matricula->motivo_retiro})" : '')
                .'; reactivada el '.now()->format('d/m/Y').'.';

            $matricula->update([
                'estado' => EstadoMatricula::Activa,
                'fecha_retiro' => null,
                'motivo_retiro' => null,
                'observaciones' => trim(($matricula->observaciones ? $matricula->observaciones."\n" : '').$nota),
            ]);
        });

        return redirect()->route('matriculas.show', $matricula)->with('ok', 'Matrícula reactivada. La salida quedó anotada en observaciones.');
    }

    /** Paso previo a matricular: buscar al alumno para no registrarlo dos veces. */
    private function buscarAlumno(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $alumnos = collect();

        if (mb_strlen($q) >= 2) {
            $alumnos = Alumno::query()
                ->select('id', 'codigo', 'documento', 'nombres', 'apellidos', 'activo')
                ->with(['matriculas' => fn ($m) => $m->select('id', 'alumno_id', 'periodo_id', 'seccion_id', 'estado')
                    ->with('periodo:id,nombre', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre')
                    ->orderByDesc('periodo_id')])
                ->where(fn (Builder $w) => $w
                    ->where('documento', 'like', $q.'%')
                    ->orWhere('codigo', 'like', $q.'%')
                    ->orWhere('apellidos', 'like', '%'.$q.'%')
                    ->orWhereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ['%'.$q.'%']))
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->limit(20)
                ->get();
        }

        return view('matricula.matriculas.alumno', [
            'q' => $q,
            'alumnos' => $alumnos,
            'periodo' => $request->query('periodo'),
            'rutaNuevoAlumno' => Route::has('alumnos.create') ? route('alumnos.create') : null,
        ]);
    }

    /**
     * Sugerencia de tipo: continuidad si tuvo matrícula el año anterior; reingreso si estuvo antes;
     * nuevo si nunca estuvo. El traslado lo elige quien matricula.
     *
     * @return array{0: TipoIngreso, 1: string|null}
     */
    private function tipoSugerido(Alumno $alumno, PeriodoLectivo $periodo): array
    {
        $anterior = $this->anios->anterior($periodo);
        $previas = $alumno->matriculas->filter(fn (Matricula $m) => $m->periodo && $m->periodo->fecha_inicio->lt($periodo->fecha_inicio));

        if ($anterior && $previas->contains('periodo_id', $anterior->id)) {
            return [TipoIngreso::Continuidad, "Tuvo matrícula en {$anterior->nombre}."];
        }
        if ($previas->isNotEmpty()) {
            return [TipoIngreso::Reingreso, "Estuvo en el colegio en {$previas->sortByDesc(fn ($m) => $m->periodo->fecha_inicio)->first()->periodo->nombre}."];
        }

        return [TipoIngreso::Nuevo, null];
    }

    /** @return array<string, mixed> */
    private function listado(Request $request, ?PeriodoLectivo $periodo, ?int $seccionId): array
    {
        $l = Listado::desde($request, self::FILTROS, self::ORDENES);
        $datos = $l->datos(['matriculas' => null, 'contadores' => null, 'error' => false, 'periodo' => $periodo, 'seccionId' => $seccionId]);

        if (! $periodo) {
            return $datos;
        }

        try {
            $base = Matricula::query()
                ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
                ->join('secciones', 'secciones.id', '=', 'matriculas.seccion_id')
                ->join('grados', 'grados.id', '=', 'secciones.grado_id')
                ->where('matriculas.periodo_id', $periodo->id)
                ->when($seccionId, fn (Builder $b) => $b->where('matriculas.seccion_id', $seccionId))
                ->when($l->q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                    ->where('alumnos.codigo', 'like', $l->q.'%')
                    ->orWhere('alumnos.documento', 'like', $l->q.'%')
                    ->orWhere('alumnos.apellidos', 'like', '%'.$l->q.'%')
                    ->orWhereRaw("CONCAT(alumnos.nombres, ' ', alumnos.apellidos) LIKE ?", ['%'.$l->q.'%'])));

            // Un solo GROUP BY para todos los contadores.
            $porEstado = (clone $base)->selectRaw('matriculas.estado AS estado, COUNT(*) AS n')->groupBy('matriculas.estado')->pluck('n', 'estado');
            $datos['contadores'] = ['todas' => (int) $porEstado->sum()] + collect(self::FILTROS)->slice(1)
                ->mapWithKeys(fn (string $e) => [$e => (int) ($porEstado[$e] ?? 0)])->all();

            $columna = $l->columnaOrden('alumnos.apellidos');
            $datos['matriculas'] = $base
                ->select('matriculas.*')
                ->with('alumno:id,codigo,documento,nombres,apellidos', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre')
                ->when($l->f !== 'todas', fn (Builder $b) => $b->where('matriculas.estado', $l->f))
                ->orderBy($columna, $l->direccion())
                ->when($columna === 'grados.orden', fn (Builder $b) => $b->orderBy('secciones.nombre', $l->direccion()))
                ->orderBy('alumnos.apellidos')
                ->orderBy('alumnos.nombres')
                ->orderBy('matriculas.id')
                ->paginate($l->per)
                ->withQueryString();
        } catch (QueryException|PDOException $e) {
            Log::error('Matrículas: '.$e->getMessage());
            $datos['error'] = true;
        }

        return $datos;
    }
}
