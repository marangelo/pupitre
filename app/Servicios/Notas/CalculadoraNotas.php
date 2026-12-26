<?php

namespace App\Servicios\Notas;

use App\Enums\EstadoMatricula;
use App\Models\Matricula;
use App\Models\Seccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cálculo de notas (docs/reglas-de-negocio.md, Notas). Nada de esto se guarda (regla 4).
 *
 *   Corte    = Σ de los puntos obtenidos (sobre 100). Cada componente vale su porcentaje en puntos
 *              (acumulativo 70 pts, examen 30 pts) y su suma no pasa de ese tope; sin calificar cuenta 0.
 *   Semestre = promedio de sus 2 cortes.
 *   Final    = promedio de los 4 cortes, redondeado solo al final (0.5 sube). Regla 5.
 *   Nivel    = escala de la materia sobre la nota ya redondeada.
 *
 * La suma de calificaciones se hace en SQL agregado para todas las matrículas pedidas a la vez
 * (una consulta para toda una sección); a PHP solo llegan las notas de corte ya sumadas
 * (una fila por matrícula × materia × corte).
 */
final class CalculadoraNotas
{
    /** Estados que salen en los boletines de una sección. */
    public const ESTADOS_BOLETIN = [EstadoMatricula::Activa, EstadoMatricula::Finalizada];

    /** Redondeo de la casa: 0.5 sube. Se limpia el ruido de coma flotante antes (89.4999999 → 89.5). */
    public static function redondear(float $nota): int
    {
        return (int) round(round($nota, 6), 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Nivel de la escala que contiene la nota (ya redondeada).
     *
     * @param  iterable<array{codigo:string, nombre:string, minimo:int, maximo:int}>  $niveles
     * @return array{codigo:string, nombre:string}|null
     */
    public static function nivelPara(iterable $niveles, ?int $nota): ?array
    {
        if ($nota === null) {
            return null;
        }
        foreach ($niveles as $n) {
            if ($nota >= $n['minimo'] && $nota <= $n['maximo']) {
                return ['codigo' => $n['codigo'], 'nombre' => $n['nombre']];
            }
        }

        return null;
    }

    /**
     * Nota de corte (sin redondear) por matrícula, materia y corte, en una sola consulta agregada.
     * Solo aparecen las combinaciones con al menos una evaluación.
     *
     * @param  list<int>  $matriculaIds
     * @param  list<int>|null  $corteIds  null = todos
     * @return Collection<int, object{matricula_id:int, materia_id:int, corte_id:int, nota:string}>
     */
    public function notasDeCorte(array $matriculaIds, ?int $materiaId = null, ?array $corteIds = null): Collection
    {
        if (! $matriculaIds || ($corteIds !== null && ! $corteIds)) {
            return collect();
        }

        return $this->consultaNotasDeCorte($matriculaIds, $materiaId, $corteIds)->get();
    }

    /**
     * Promedio (sin redondear) de la nota de corte de los alumnos activos de cada sección, por materia y corte.
     * Para "Mis clases" del docente. Una sola consulta agregada.
     *
     * @param  list<int>  $seccionIds
     * @param  list<int>  $materiaIds
     * @return array<string, float> "seccion-materia-corte" => promedio
     */
    public function promediosDeClase(array $seccionIds, array $materiaIds): array
    {
        if (! $seccionIds || ! $materiaIds) {
            return [];
        }
        $matriculaIds = Matricula::query()->whereIn('seccion_id', $seccionIds)->activas()->pluck('id')->all();
        if (! $matriculaIds) {
            return [];
        }

        $porAlumno = $this->consultaNotasDeCorte($matriculaIds, null, null, $materiaIds);

        return DB::query()->fromSub($porAlumno, 'n')
            ->groupBy('n.seccion_id', 'n.materia_id', 'n.corte_id')
            ->selectRaw('n.seccion_id, n.materia_id, n.corte_id, AVG(n.nota) AS promedio')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->seccion_id}-{$r->materia_id}-{$r->corte_id}" => (float) $r->promedio])
            ->all();
    }

    /** Consulta de la nota de corte por matrícula, materia y corte (ver notasDeCorte). */
    private function consultaNotasDeCorte(array $matriculaIds, ?int $materiaId = null, ?array $corteIds = null, ?array $materiaIds = null): \Illuminate\Database\Query\Builder
    {

        // Por componente: Σ puntos obtenidos (0 si no hay calificación), con tope en lo que vale el componente.
        $porComponente = DB::table('matriculas as mt')
            ->join('evaluaciones as e', 'e.seccion_id', '=', 'mt.seccion_id')
            ->join('componentes_nota as k', 'k.id', '=', 'e.componente_id')
            ->leftJoin('calificaciones as q', fn ($j) => $j->on('q.evaluacion_id', '=', 'e.id')->on('q.matricula_id', '=', 'mt.id'))
            ->whereIn('mt.id', $matriculaIds)
            ->when($materiaId !== null, fn ($q) => $q->where('e.materia_id', $materiaId))
            ->when($materiaIds !== null, fn ($q) => $q->whereIn('e.materia_id', $materiaIds))
            ->when($corteIds !== null, fn ($q) => $q->whereIn('e.corte_id', $corteIds))
            ->groupBy('mt.id', 'mt.seccion_id', 'e.materia_id', 'e.corte_id', 'k.id', 'k.porcentaje')
            ->selectRaw('mt.id AS matricula_id, mt.seccion_id, e.materia_id, e.corte_id, LEAST(SUM(COALESCE(q.puntos, 0)), k.porcentaje) AS valor');

        return DB::query()->fromSub($porComponente, 'p')
            ->groupBy('p.matricula_id', 'p.seccion_id', 'p.materia_id', 'p.corte_id')
            ->selectRaw('p.matricula_id, p.seccion_id, p.materia_id, p.corte_id, SUM(p.valor) AS nota');
    }

    /**
     * Nota del corte (sin redondear) de cada matrícula en una materia y corte. Para la planilla del docente.
     *
     * @param  list<int>  $matriculaIds
     * @return array<int, float> matricula_id => nota (las matrículas sin evaluaciones no aparecen)
     */
    public function notaDelCorte(array $matriculaIds, int $materiaId, int $corteId): array
    {
        return $this->notasDeCorte($matriculaIds, $materiaId, [$corteId])
            ->mapWithKeys(fn ($r) => [(int) $r->matricula_id => (float) $r->nota])
            ->all();
    }

    /** Boletín de una matrícula. $soloCerrados: solo cortes cerrados (lo que ven los padres). */
    public function boletinDeMatricula(Matricula $matricula, bool $soloCerrados = false): Boletin
    {
        $matricula->loadMissing(['alumno:id,codigo,nombres,apellidos', 'seccion.grado:id,nombre', 'seccion.periodo:id,nombre,nota_minima']);

        return $this->armar($matricula->seccion, collect([$matricula]), $soloCerrados)[$matricula->id];
    }

    /**
     * Boletín para el portal de familias: respeta config('notas.padres_ven_al_cerrar').
     * Quien lo llama debe haber comprobado antes que el encargado puede ver a este alumno (regla 8).
     */
    public function boletinParaFamilia(Matricula $matricula): Boletin
    {
        return $this->boletinDeMatricula($matricula, (bool) config('notas.padres_ven_al_cerrar', true));
    }

    /**
     * Boletines de toda una sección (ordenados por apellidos), con pocas consultas.
     *
     * @param  list<EstadoMatricula>  $estados
     * @return array<int, Boletin> matricula_id => boletín
     */
    public function boletinesDeSeccion(Seccion $seccion, bool $soloCerrados = false, array $estados = self::ESTADOS_BOLETIN): array
    {
        $seccion->loadMissing(['grado:id,nombre', 'periodo:id,nombre,nota_minima']);

        $matriculas = Matricula::query()
            ->select('matriculas.*')
            ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
            ->where('matriculas.seccion_id', $seccion->id)
            ->whereIn('matriculas.estado', array_map(fn (EstadoMatricula $e) => $e->value, $estados))
            ->orderBy('alumnos.apellidos')->orderBy('alumnos.nombres')
            ->with('alumno:id,codigo,nombres,apellidos')
            ->get();

        return $this->armar($seccion, $matriculas, $soloCerrados);
    }

    /**
     * @param  Collection<int, Matricula>  $matriculas  todas de $seccion, con alumno cargado
     * @return array<int, Boletin>
     */
    private function armar(Seccion $seccion, Collection $matriculas, bool $soloCerrados): array
    {
        if ($matriculas->isEmpty()) {
            return [];
        }

        // Cortes del año (4 filas): id => [numero, cerrado].
        $cortes = DB::table('cortes')
            ->join('semestres', 'semestres.id', '=', 'cortes.semestre_id')
            ->where('semestres.periodo_id', $seccion->periodo_id)
            ->when($soloCerrados, fn ($q) => $q->where('cortes.cerrado', true))
            ->orderBy('cortes.numero')
            ->get(['cortes.id', 'cortes.numero', 'cortes.cerrado'])
            ->keyBy('id');
        $numeroDe = $cortes->map(fn ($c) => (int) $c->numero)->all();
        $estadoCortes = $cortes->mapWithKeys(fn ($c) => [(int) $c->numero => (bool) $c->cerrado])->all();

        $ids = $matriculas->pluck('id')->all();
        $notas = $this->notasDeCorte($ids, corteIds: array_keys($numeroDe));

        // Materias: el plan del grado en el orden del boletín, más cualquier otra con evaluaciones.
        $materias = DB::table('materias')
            ->where(fn ($q) => $q
                ->whereIn('id', DB::table('grado_materias')->where('grado_id', $seccion->grado_id)->select('materia_id'))
                ->orWhereIn('id', $notas->pluck('materia_id')->unique()->all()))
            ->orderBy('orden_boletin')->orderBy('nombre')
            ->get(['id', 'nombre', 'escala_id']);

        $niveles = DB::table('escala_niveles')
            ->whereIn('escala_id', $materias->pluck('escala_id')->unique()->all())
            ->orderBy('minimo')
            ->get(['escala_id', 'codigo', 'nombre', 'minimo', 'maximo'])
            ->groupBy('escala_id')
            ->map(fn ($g) => $g->map(fn ($n) => ['codigo' => $n->codigo, 'nombre' => $n->nombre, 'minimo' => (int) $n->minimo, 'maximo' => (int) $n->maximo])->all());

        // [matricula][materia][numero de corte] = nota
        $tabla = [];
        foreach ($notas as $r) {
            $tabla[(int) $r->matricula_id][(int) $r->materia_id][$numeroDe[(int) $r->corte_id]] = (float) $r->nota;
        }

        $asistencias = [];
        if ($numeroDe) {
            DB::table('asistencias_corte')
                ->whereIn('matricula_id', $ids)
                ->whereIn('corte_id', array_keys($numeroDe))
                ->get(['matricula_id', 'corte_id', 'porcentaje_asistencia', 'porcentaje_puntualidad', 'inasistencias'])
                ->each(function ($a) use (&$asistencias, $numeroDe) {
                    $asistencias[(int) $a->matricula_id][$numeroDe[(int) $a->corte_id]] = [
                        'asistencia' => (float) $a->porcentaje_asistencia,
                        'puntualidad' => (float) $a->porcentaje_puntualidad,
                        'inasistencias' => (int) $a->inasistencias,
                    ];
                });
        }

        $etiqueta = trim(($seccion->grado?->nombre ?? '').' '.$seccion->nombre);
        $boletines = [];
        foreach ($matriculas as $m) {
            $filas = [];
            foreach ($materias as $materia) {
                $porCorte = [];
                foreach ([1, 2, 3, 4] as $n) {
                    $porCorte[$n] = in_array($n, $numeroDe, true) ? ($tabla[$m->id][$materia->id][$n] ?? null) : null;
                }
                $filas[] = new FilaBoletin((int) $materia->id, $materia->nombre, $porCorte, $niveles[$materia->escala_id] ?? []);
            }

            ksort($estadoCortes);
            $boletines[$m->id] = new Boletin(
                matriculaId: $m->id,
                alumno: trim($m->alumno->apellidos.', '.$m->alumno->nombres, ' ,'),
                codigo: (string) $m->alumno->codigo,
                seccion: $etiqueta,
                periodo: (string) $seccion->periodo?->nombre,
                estado: $m->estado->etiqueta(),
                notaMinima: (float) ($seccion->periodo?->nota_minima ?? 60),
                filas: $filas,
                asistencias: $asistencias[$m->id] ?? [],
                cortes: $estadoCortes,
                soloCerrados: $soloCerrados,
            );
        }

        return $boletines;
    }
}
