<?php

namespace App\Servicios\Portal;

use App\Models\Matricula;
use App\Models\Pago;
use App\Servicios\Academico\PeriodoActual;
use App\Servicios\Cobros\Saldos;
use App\Servicios\Notas\CalculadoraNotas;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lo que una familia puede ver en el portal (regla 8 de AGENTS.md).
 *
 * Toda consulta parte del encargado de la cuenta (usuarios.encargado_id) y de alumno_encargados
 * con acceso_en_linea = 1: el filtro va en el SQL, nunca se confía en IDs que mande el navegador.
 * Si la matrícula pedida no es de un hijo con acceso, se responde como si no existiera (404).
 */
final class Familia
{
    public function __construct(
        private readonly Saldos $saldos,
        private readonly CalculadoraNotas $calculadora,
        private readonly PeriodoActual $periodoActual,
    ) {}

    /** Subconsulta: alumnos que este encargado puede ver en línea. */
    private function alumnosConAcceso(int $encargadoId): Builder
    {
        return DB::table('alumno_encargados')
            ->select('alumno_id')
            ->where('encargado_id', $encargadoId)
            ->where('acceso_en_linea', 1);
    }

    /**
     * Hijos con acceso en línea y sus matrículas (todos los años), en una sola consulta.
     *
     * Cada hijo: id, nombres, apellidos, codigo, matriculas. Cada matrícula: id, periodo_id, periodo,
     * fecha_inicio, grado, seccion, estado; del año más reciente al más antiguo.
     *
     * @return Collection<int, object>
     */
    public function hijos(?int $encargadoId): Collection
    {
        if (! $encargadoId) {
            return collect();
        }

        $filas = DB::table('alumnos as al')
            ->whereIn('al.id', $this->alumnosConAcceso($encargadoId))
            ->leftJoin('matriculas as m', 'm.alumno_id', '=', 'al.id')
            ->leftJoin('periodos_lectivos as pl', 'pl.id', '=', 'm.periodo_id')
            ->leftJoin('secciones as s', 's.id', '=', 'm.seccion_id')
            ->leftJoin('grados as g', 'g.id', '=', 's.grado_id')
            ->orderBy('al.fecha_nacimiento')->orderBy('al.id')
            ->orderByDesc('pl.fecha_inicio')->orderByDesc('m.id')
            ->get([
                'al.id', 'al.nombres', 'al.apellidos', 'al.codigo',
                'm.id as matricula_id', 'm.periodo_id', 'm.estado', 'pl.nombre as periodo', 'pl.fecha_inicio',
                'g.nombre as grado', 's.nombre as seccion',
            ]);

        return $filas->groupBy('id')->map(function (Collection $g) {
            $a = $g->first();

            return (object) [
                'id' => (int) $a->id,
                'nombres' => $a->nombres,
                'apellidos' => $a->apellidos,
                'codigo' => (string) $a->codigo,
                'matriculas' => $g->whereNotNull('matricula_id')->map(fn ($m) => (object) [
                    'id' => (int) $m->matricula_id,
                    'periodo_id' => (int) $m->periodo_id,
                    'periodo' => (string) $m->periodo,
                    'fecha_inicio' => $m->fecha_inicio,
                    'grado' => (string) $m->grado,
                    'seccion' => (string) $m->seccion,
                    'estado' => (string) $m->estado,
                ])->values(),
            ];
        })->values();
    }

    /**
     * La matrícula, solo si es de un hijo con acceso en línea de este encargado. null en cualquier otro caso.
     */
    public function matriculaPermitida(?int $encargadoId, int $matriculaId): ?Matricula
    {
        if (! $encargadoId) {
            return null;
        }

        return Matricula::query()
            ->whereKey($matriculaId)
            ->whereIn('alumno_id', $this->alumnosConAcceso($encargadoId))
            ->first();
    }

    /** Matrícula que se muestra en la tarjeta: la del año vigente o, si no tiene, la más reciente. */
    public function matriculaPrincipal(object $hijo): ?object
    {
        $actual = $this->periodoActual->id();

        return $hijo->matriculas->firstWhere('periodo_id', $actual) ?? $hijo->matriculas->first();
    }

    /**
     * Resumen de cada hijo para "Mis hijos": último corte visible con su promedio, materias por
     * reforzar, asistencia del corte y saldo de la familia por hijo. Pocas consultas para todos.
     *
     * Por alumno_id: matricula, corte (número), promedio, materias, notaMinima, enRiesgo (nombres),
     * asistencia (porcentaje, inasistencias), saldo, vencido.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resumenes(Collection $hijos, bool $conCobros): array
    {
        $principales = $hijos->mapWithKeys(fn ($h) => [$h->id => $this->matriculaPrincipal($h)]);
        $matIds = $principales->filter()->pluck('id')->all();
        $periodoIds = $principales->filter()->pluck('periodo_id')->unique()->values()->all();

        // Último corte que la familia puede ver, por año (cerrado, o el que ya empezó si ven de inmediato).
        $soloCerrados = (bool) config('notas.padres_ven_al_cerrar', true);
        $cortes = $periodoIds ? DB::table('cortes')
            ->join('semestres', 'semestres.id', '=', 'cortes.semestre_id')
            ->whereIn('semestres.periodo_id', $periodoIds)
            ->when($soloCerrados, fn ($q) => $q->where('cortes.cerrado', 1), fn ($q) => $q->where('cortes.fecha_inicio', '<=', now()->toDateString()))
            ->orderBy('cortes.numero')
            ->get(['cortes.id', 'cortes.numero', 'semestres.periodo_id'])
            ->keyBy('periodo_id') : collect();
        $minimas = $periodoIds ? DB::table('periodos_lectivos')->whereIn('id', $periodoIds)->pluck('nota_minima', 'id') : collect();

        $corteIds = $cortes->pluck('id')->map(fn ($id) => (int) $id)->all();
        $notas = $matIds && $corteIds ? $this->calculadora->notasDeCorte($matIds, corteIds: $corteIds) : collect();
        $nombres = $notas->isEmpty() ? collect() : DB::table('materias')->whereIn('id', $notas->pluck('materia_id')->unique()->all())->pluck('nombre', 'id');

        $asistencias = $matIds && $corteIds ? DB::table('asistencias_corte')
            ->whereIn('matricula_id', $matIds)->whereIn('corte_id', $corteIds)
            ->get(['matricula_id', 'corte_id', 'porcentaje_asistencia', 'inasistencias'])
            ->keyBy(fn ($a) => $a->matricula_id.'-'.$a->corte_id) : collect();

        // Saldo de todos los años del hijo (una deuda vieja también cuenta).
        $totales = collect();
        if ($conCobros) {
            $todas = $hijos->flatMap(fn ($h) => $h->matriculas->pluck('id'))->all();
            $totales = $this->saldos->totalesPorMatricula($todas);
        }

        $resumen = [];
        foreach ($hijos as $h) {
            $m = $principales[$h->id];
            $corte = $m ? $cortes->get($m->periodo_id) : null;
            $minima = (float) ($m ? ($minimas[$m->periodo_id] ?? 60) : 60);
            $delCorte = $corte ? $notas->where('matricula_id', $m->id)->where('corte_id', $corte->id) : collect();

            $enRiesgo = $delCorte
                ->filter(fn ($n) => CalculadoraNotas::redondear((float) $n->nota) < $minima)
                ->map(fn ($n) => (string) ($nombres[$n->materia_id] ?? ''))
                ->sort()->values()->all();

            $asis = $corte ? $asistencias->get($m->id.'-'.$corte->id) : null;
            $deudas = $h->matriculas->map(fn ($x) => $totales->get($x->id));

            $resumen[$h->id] = [
                'matricula' => $m,
                'corte' => $corte ? (int) $corte->numero : null,
                'promedio' => $delCorte->isNotEmpty() ? CalculadoraNotas::redondear($delCorte->avg(fn ($n) => (float) $n->nota)) : null,
                'materias' => $delCorte->count(),
                'notaMinima' => $minima,
                'enRiesgo' => $enRiesgo,
                'asistencia' => $asis ? ['porcentaje' => (float) $asis->porcentaje_asistencia, 'inasistencias' => (int) $asis->inasistencias] : null,
                'saldo' => (float) $deudas->sum(fn ($t) => $t ? max(0, (float) $t->saldo) : 0),
                'vencido' => (float) $deudas->sum(fn ($t) => $t ? max(0, (float) $t->vencido) : 0),
            ];
        }

        return $resumen;
    }

    /**
     * Su paso por la Academia: un renglón por año de cada hijo (del más reciente al más antiguo), con
     * lo que la familia puede ver de ese año. Pocas consultas agregadas para todos los hijos y años.
     *
     * Cada renglón: matricula (de hijos()), promedio (int|null), final (bool: los 4 cortes ya visibles),
     * cortes (cuántos visibles), materias, reprobadas (cuántas con final bajo la mínima), notaMinima,
     * asistencia (promedio % de los cortes visibles|null), inasistencias, saldo, vencido.
     *
     * Promedio: el de las notas de cada materia, sin redondear, redondeado solo al final (regla 5).
     * Con el año completo usa la nota final de cada materia; si no, lo que va del año ("a la fecha").
     *
     * @return array<int, list<array<string, mixed>>> alumno_id => renglones
     */
    public function historial(Collection $hijos, bool $conCobros): array
    {
        $matriculas = $hijos->flatMap(fn ($h) => $h->matriculas);
        $matIds = $matriculas->pluck('id')->all();
        $periodoIds = $matriculas->pluck('periodo_id')->unique()->values()->all();
        if (! $matIds) {
            return $hijos->mapWithKeys(fn ($h) => [$h->id => []])->all();
        }

        $soloCerrados = (bool) config('notas.padres_ven_al_cerrar', true);
        $cortes = DB::table('cortes')
            ->join('semestres', 'semestres.id', '=', 'cortes.semestre_id')
            ->whereIn('semestres.periodo_id', $periodoIds)
            ->when($soloCerrados, fn ($q) => $q->where('cortes.cerrado', 1), fn ($q) => $q->where('cortes.fecha_inicio', '<=', now()->toDateString()))
            ->get(['cortes.id', 'cortes.numero', 'semestres.periodo_id']);
        $corteIds = $cortes->pluck('id')->map(fn ($id) => (int) $id)->all();
        $cortesPorPeriodo = $cortes->groupBy('periodo_id')->map->count();
        $minimas = DB::table('periodos_lectivos')->whereIn('id', $periodoIds)->pluck('nota_minima', 'id');

        $notas = $corteIds ? $this->calculadora->notasDeCorte($matIds, corteIds: $corteIds)->groupBy('matricula_id') : collect();
        $asistencias = $corteIds ? DB::table('asistencias_corte')
            ->whereIn('matricula_id', $matIds)->whereIn('corte_id', $corteIds)
            ->groupBy('matricula_id')
            ->selectRaw('matricula_id, AVG(porcentaje_asistencia) AS porcentaje, SUM(inasistencias) AS inasistencias')
            ->get()->keyBy('matricula_id') : collect();
        $totales = $conCobros ? $this->saldos->totalesPorMatricula($matIds) : collect();

        $r = [];
        foreach ($hijos as $h) {
            $r[$h->id] = $h->matriculas->map(function ($m) use ($notas, $asistencias, $totales, $cortesPorPeriodo, $minimas) {
                $minima = (float) ($minimas[$m->periodo_id] ?? 60);
                $completo = (int) ($cortesPorPeriodo[$m->periodo_id] ?? 0) === 4;

                // Nota de cada materia: promedio de sus cortes sin redondear.
                $porMateria = ($notas->get($m->id) ?? collect())->groupBy('materia_id')
                    ->map(fn ($g) => ['nota' => $g->avg(fn ($n) => (float) $n->nota), 'cortes' => $g->count()]);
                $finales = $completo ? $porMateria->filter(fn ($x) => $x['cortes'] === 4) : collect();
                $base = $finales->isNotEmpty() ? $finales : $porMateria;
                $asis = $asistencias->get($m->id);
                $t = $totales->get($m->id);

                return [
                    'matricula' => $m,
                    'promedio' => $base->isNotEmpty() ? CalculadoraNotas::redondear($base->avg('nota')) : null,
                    'final' => $finales->isNotEmpty(),
                    'cortes' => (int) ($cortesPorPeriodo[$m->periodo_id] ?? 0),
                    'materias' => $base->count(),
                    'reprobadas' => $finales->filter(fn ($x) => CalculadoraNotas::redondear($x['nota']) < $minima)->count(),
                    'notaMinima' => $minima,
                    'asistencia' => $asis ? round((float) $asis->porcentaje, 1) : null,
                    'inasistencias' => $asis ? (int) $asis->inasistencias : 0,
                    'saldo' => $t ? max(0, (float) $t->saldo) : 0.0,
                    'vencido' => $t ? max(0, (float) $t->vencido) : 0.0,
                ];
            })->values()->all();
        }

        return $r;
    }

    /**
     * Niveles de la escala de cada materia del boletín, para poner nivel también a la nota "a la fecha".
     *
     * @param  list<int>  $materiaIds
     * @return array<int, list<array{codigo:string, nombre:string, minimo:int, maximo:int}>> materia_id => niveles
     */
    public function nivelesPorMateria(array $materiaIds): array
    {
        if (! $materiaIds) {
            return [];
        }

        return DB::table('materias as ma')
            ->join('escala_niveles as n', 'n.escala_id', '=', 'ma.escala_id')
            ->whereIn('ma.id', $materiaIds)
            ->orderBy('n.minimo')
            ->get(['ma.id as materia_id', 'n.codigo', 'n.nombre', 'n.minimo', 'n.maximo'])
            ->groupBy('materia_id')
            ->map(fn ($g) => $g->map(fn ($n) => ['codigo' => $n->codigo, 'nombre' => $n->nombre, 'minimo' => (int) $n->minimo, 'maximo' => (int) $n->maximo])->values()->all())
            ->all();
    }

    /**
     * Recibos vigentes (no anulados) aplicados a estas matrículas, con lo aplicado a ellas.
     * No incluye quién lo registró.
     *
     * @param  list<int>  $matriculaIds  ya filtradas por matriculaPermitida()/hijos()
     * @return Collection<int, Pago>
     */
    public function recibosRecientes(array $matriculaIds, int $limite = 10): Collection
    {
        $ids = $matriculaIds ?: [0];
        $deEstos = fn ($q) => $q->whereIn('cargo_id', DB::table('cargos')->select('id')->whereIn('matricula_id', $ids));

        return Pago::query()
            ->select(['pagos.id', 'pagos.numero_recibo', 'pagos.fecha_pago', 'pagos.metodo'])
            ->noAnulados()
            ->whereHas('detalles', $deEstos)
            ->withSum(['detalles as aplicado' => $deEstos], 'monto_aplicado')
            ->orderByDesc('fecha_pago')->orderByDesc('id')
            ->limit($limite)
            ->get();
    }
}
