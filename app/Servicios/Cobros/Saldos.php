<?php

namespace App\Servicios\Cobros;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saldos de los cargos, calculados en SQL (regla 4: se calculan, no se guardan).
 *
 *   saldo   = monto − descuento − Σ pago_detalles.monto_aplicado de recibos NO anulados
 *   vencido = saldo > 0 y fecha_vencimiento anterior a hoy
 *   estado  = anulado | pagado (saldo ≤ 0) | vencido | pendiente
 *
 * Todo se suma en MySQL (LEFT JOIN pago_detalles + pagos, GROUP BY cargo): nunca se traen los
 * pagos a PHP para sumarlos. Los importes vuelven como texto con 2 decimales ('150.00').
 *
 * Lo usan Estado de cuenta, Pagos y el Portal de familias.
 */
final class Saldos
{
    /**
     * Una fila por cargo con su saldo. $filtro recibe la consulta (alias c = cargos) para acotarla
     * antes de agrupar, p. ej. fn ($q) => $q->whereIn('c.matricula_id', $ids).
     *
     * Columnas: id, matricula_id, concepto_id, actividad_id, mes, descripcion, monto, descuento,
     * fecha_emision, fecha_vencimiento, anulado, pagado, saldo.
     */
    public function porCargo(Closure $filtro): Builder
    {
        $q = DB::table('cargos as c')
            ->leftJoin('pago_detalles as d', 'd.cargo_id', '=', 'c.id')
            ->leftJoin('pagos as p', fn ($j) => $j->on('p.id', '=', 'd.pago_id')->where('p.anulado', '=', 0))
            ->select([
                'c.id', 'c.matricula_id', 'c.concepto_id', 'c.actividad_id', 'c.mes', 'c.descripcion',
                'c.monto', 'c.descuento', 'c.fecha_emision', 'c.fecha_vencimiento', 'c.anulado',
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN d.monto_aplicado END), 0) AS pagado')
            ->selectRaw('c.monto - c.descuento - COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN d.monto_aplicado END), 0) AS saldo')
            ->groupBy('c.id');

        $filtro($q);

        return $q;
    }

    /**
     * Cargos con saldo y datos para mostrarlos (concepto, actividad, alumno, año).
     * Columnas extra: concepto, tipo, actividad, alumno_id, alumno, alumno_codigo, periodo, estado, vencido (0/1).
     *
     * @param  list<int>  $matriculaIds
     */
    public function consultaCargos(array $matriculaIds, bool $incluirAnulados = true, bool $soloConSaldo = false, ?Carbon $hoy = null): Builder
    {
        $hoy = ($hoy ?? Carbon::today())->toDateString();
        $ids = array_values(array_map('intval', $matriculaIds)) ?: [0];

        $base = $this->porCargo(function (Builder $q) use ($ids, $incluirAnulados) {
            $q->whereIn('c.matricula_id', $ids);
            if (! $incluirAnulados) {
                $q->where('c.anulado', 0);
            }
        });

        return DB::query()->fromSub($base, 'x')
            ->join('conceptos_cobro as co', 'co.id', '=', 'x.concepto_id')
            ->leftJoin('actividades as ac', 'ac.id', '=', 'x.actividad_id')
            ->join('matriculas as m', 'm.id', '=', 'x.matricula_id')
            ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
            ->join('periodos_lectivos as pl', 'pl.id', '=', 'm.periodo_id')
            ->select('x.*', 'co.nombre as concepto', 'co.tipo', 'ac.nombre as actividad', 'al.id as alumno_id', 'al.codigo as alumno_codigo', 'pl.nombre as periodo')
            ->selectRaw("CONCAT(al.nombres, ' ', al.apellidos) AS alumno")
            ->selectRaw('CASE WHEN x.anulado = 0 AND x.saldo > 0 AND x.fecha_vencimiento < ? THEN 1 ELSE 0 END AS vencido', [$hoy])
            ->selectRaw("CASE WHEN x.anulado = 1 THEN 'anulado' WHEN x.saldo <= 0 THEN 'pagado' WHEN x.fecha_vencimiento < ? THEN 'vencido' ELSE 'pendiente' END AS estado", [$hoy])
            ->when($soloConSaldo, fn (Builder $q) => $q->where('x.anulado', 0)->where('x.saldo', '>', 0))
            ->orderBy('x.fecha_vencimiento')->orderBy('x.id');
    }

    /** Cargos de una matrícula (con anulados). @return Collection<int, object> */
    public function cargosDeMatricula(int $matriculaId, bool $incluirAnulados = true, ?Carbon $hoy = null): Collection
    {
        return $this->consultaCargos([$matriculaId], $incluirAnulados, false, $hoy)->get();
    }

    /** Cargos con saldo pendiente de una o varias matrículas (p. ej. hermanos), del más antiguo al más reciente. @return Collection<int, object> */
    public function cargosConSaldo(array $matriculaIds, ?Carbon $hoy = null): Collection
    {
        return $this->consultaCargos($matriculaIds, false, true, $hoy)->get();
    }

    /** Saldo de un cargo (texto con 2 decimales; '0.00' si está anulado). */
    public function saldoDeCargo(int $cargoId): string
    {
        $fila = $this->porCargo(fn (Builder $q) => $q->where('c.id', $cargoId))->first();

        return $fila && ! $fila->anulado ? number_format((float) $fila->saldo, 2, '.', '') : '0.00';
    }

    /**
     * Saldo de varios cargos, en centavos (para validar pagos sin errores de redondeo).
     *
     * @param  list<int>  $cargoIds
     * @return array<int, int> cargo_id => saldo en centavos (los anulados no aparecen)
     */
    public function saldosEnCentavos(array $cargoIds): array
    {
        return $this->porCargo(fn (Builder $q) => $q->whereIn('c.id', $cargoIds ?: [0])->where('c.anulado', 0))
            ->get()
            ->mapWithKeys(fn ($f) => [(int) $f->id => (int) round(((float) $f->saldo) * 100)])
            ->all();
    }

    /**
     * Totales por matrícula (sin cargos anulados): monto, descuento, pagado, saldo, vencido, cargos.
     * La subconsulta sirve para unirla a un listado (leftJoinSub) sin traer cargos a PHP.
     *
     * @param  Closure|null  $filtro  acota los cargos (alias c), p. ej. por periodo
     */
    public function consultaTotales(?Closure $filtro = null, ?Carbon $hoy = null): Builder
    {
        $hoy = ($hoy ?? Carbon::today())->toDateString();
        $base = $this->porCargo(function (Builder $q) use ($filtro) {
            $q->where('c.anulado', 0);
            if ($filtro) {
                $filtro($q);
            }
        });

        return DB::query()->fromSub($base, 'x')
            ->select('x.matricula_id')
            ->selectRaw('COUNT(*) AS cargos')
            ->selectRaw('SUM(x.monto) AS monto')
            ->selectRaw('SUM(x.descuento) AS descuento')
            ->selectRaw('SUM(x.pagado) AS pagado')
            ->selectRaw('SUM(x.saldo) AS saldo')
            ->selectRaw('SUM(CASE WHEN x.saldo > 0 AND x.fecha_vencimiento < ? THEN x.saldo ELSE 0 END) AS vencido', [$hoy])
            ->groupBy('x.matricula_id');
    }

    /** Subconsulta de totales de las matrículas de un año (para leftJoinSub en listados). */
    public function consultaTotalesDePeriodo(int $periodoId, ?Carbon $hoy = null): Builder
    {
        return $this->consultaTotales(fn (Builder $q) => $q->whereIn('c.matricula_id', DB::table('matriculas')->select('id')->where('periodo_id', $periodoId)), $hoy);
    }

    /**
     * Totales de varias matrículas.
     *
     * @param  list<int>  $matriculaIds
     * @return Collection<int, object> indexada por matricula_id (las que no tienen cargos no aparecen)
     */
    public function totalesPorMatricula(array $matriculaIds, ?Carbon $hoy = null): Collection
    {
        $ids = array_values(array_map('intval', $matriculaIds)) ?: [0];

        return $this->consultaTotales(fn (Builder $q) => $q->whereIn('c.matricula_id', $ids), $hoy)->get()->keyBy('matricula_id');
    }

    /**
     * Suma de los totales de varias matrículas (una familia).
     *
     * @return array{monto:float, descuento:float, pagado:float, saldo:float, vencido:float}
     */
    public function totalGeneral(array $matriculaIds, ?Carbon $hoy = null): array
    {
        $t = $this->totalesPorMatricula($matriculaIds, $hoy);

        return [
            'monto' => (float) $t->sum('monto'),
            'descuento' => (float) $t->sum('descuento'),
            'pagado' => (float) $t->sum('pagado'),
            'saldo' => (float) $t->sum('saldo'),
            'vencido' => (float) $t->sum('vencido'),
        ];
    }

    /**
     * Matrículas de los hijos de un encargado (todos los años, o solo $periodoId).
     * $soloConAcceso: solo los alumnos con acceso_en_linea (Portal de familias, regla 8).
     *
     * @return list<int>
     */
    public function matriculasDeEncargado(int $encargadoId, ?int $periodoId = null, bool $soloConAcceso = false): array
    {
        return DB::table('alumno_encargados as ae')
            ->join('matriculas as m', 'm.alumno_id', '=', 'ae.alumno_id')
            ->where('ae.encargado_id', $encargadoId)
            ->when($soloConAcceso, fn (Builder $q) => $q->where('ae.acceso_en_linea', 1))
            ->when($periodoId, fn (Builder $q) => $q->where('m.periodo_id', $periodoId))
            ->pluck('m.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Morosidad: matrículas de un año con saldo vencido, de la mayor deuda a la menor.
     * Columnas: matricula_id, alumno_id, alumno, codigo, seccion_id, grado, seccion, saldo, vencido, cargos_vencidos.
     */
    public function morosidad(int $periodoId, ?int $seccionId = null, ?Carbon $hoy = null): Builder
    {
        $hoy = ($hoy ?? Carbon::today())->toDateString();
        $base = $this->porCargo(fn (Builder $q) => $q->where('c.anulado', 0)
            ->whereIn('c.matricula_id', DB::table('matriculas')->select('id')->where('periodo_id', $periodoId)
                ->when($seccionId, fn (Builder $s) => $s->where('seccion_id', $seccionId))));

        return DB::query()->fromSub($base, 'x')
            ->join('matriculas as m', 'm.id', '=', 'x.matricula_id')
            ->join('alumnos as al', 'al.id', '=', 'm.alumno_id')
            ->join('secciones as s', 's.id', '=', 'm.seccion_id')
            ->join('grados as g', 'g.id', '=', 's.grado_id')
            ->select('x.matricula_id', 'al.id as alumno_id', 'al.codigo', 's.id as seccion_id', 'g.orden as grado_orden', 'g.nombre as grado', 's.nombre as seccion')
            ->selectRaw("CONCAT(al.apellidos, ', ', al.nombres) AS alumno")
            ->selectRaw('SUM(x.saldo) AS saldo')
            ->selectRaw('SUM(CASE WHEN x.saldo > 0 AND x.fecha_vencimiento < ? THEN x.saldo ELSE 0 END) AS vencido', [$hoy])
            ->selectRaw('SUM(CASE WHEN x.saldo > 0 AND x.fecha_vencimiento < ? THEN 1 ELSE 0 END) AS cargos_vencidos', [$hoy])
            ->groupBy('x.matricula_id', 'al.id', 'al.codigo', 'al.apellidos', 'al.nombres', 's.id', 'g.orden', 'g.nombre', 's.nombre')
            ->havingRaw('vencido > 0')
            ->orderByDesc('vencido');
    }

    /**
     * Resumen de morosidad por sección de un año: alumnos con deuda vencida y monto vencido.
     * Columnas: seccion_id, grado, seccion, alumnos_morosos, vencido.
     */
    public function morosidadPorSeccion(int $periodoId, ?Carbon $hoy = null): Collection
    {
        return DB::query()->fromSub($this->morosidad($periodoId, null, $hoy)->reorder(), 'mo')
            ->select('mo.seccion_id', 'mo.grado_orden', 'mo.grado', 'mo.seccion')
            ->selectRaw('COUNT(*) AS alumnos_morosos')
            ->selectRaw('SUM(mo.vencido) AS vencido')
            ->groupBy('mo.seccion_id', 'mo.grado_orden', 'mo.grado', 'mo.seccion')
            ->orderBy('mo.grado_orden')->orderBy('mo.seccion')
            ->get();
    }
}
