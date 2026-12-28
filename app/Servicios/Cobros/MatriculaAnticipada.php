<?php

namespace App\Servicios\Cobros;

use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use Illuminate\Support\Facades\DB;

/**
 * Matrícula anticipada: a fin de año, el alumno que se queda paga la matrícula del año siguiente sin
 * que ese año esté abierto (docs/reglas-de-negocio.md, Cobros y pagos).
 *
 *  - Es un cobro del año en curso: una actividad «Matrícula 2027 (anticipada)» con el concepto
 *    config('cobros.concepto_anticipada') (tipo otro). Caja la ofrece como cualquier otro cobro.
 *  - El precio es el del año que viene; el último grado no la paga (egresa): precio 0 para ese grado.
 *  - Al matricular al alumno en el año siguiente, si tiene ese cargo vigente en el año anterior, no se le
 *    genera ni se le ofrece la matrícula otra vez (GeneradorCargos, CobrosPorAgregar).
 *
 * No cambia tablas: cargos sigue colgando de la matrícula del año en que se cobró.
 */
final class MatriculaAnticipada
{
    /** Concepto de la matrícula anticipada (se crea la primera vez). */
    public function concepto(): ConceptoCobro
    {
        return ConceptoCobro::query()->firstOrCreate(
            ['nombre' => (string) config('cobros.concepto_anticipada')],
            ['tipo' => TipoConcepto::Otro, 'activo' => true],
        );
    }

    /** Id del concepto, sin crearlo (null si nunca se usó). */
    public function conceptoId(): ?int
    {
        $id = ConceptoCobro::query()->where('nombre', (string) config('cobros.concepto_anticipada'))->value('id');

        return $id ? (int) $id : null;
    }

    /** Nombre del año siguiente: «2027» si el año es un número; si no, «el año siguiente». */
    public static function siguiente(PeriodoLectivo $periodo): string
    {
        return is_numeric($periodo->nombre) ? (string) ((int) $periodo->nombre + 1) : 'el año siguiente';
    }

    /** ¿Ya existe un año después de este? Entonces la matrícula se cobra en ese año, no por adelantado. */
    public static function haySiguiente(PeriodoLectivo $periodo): bool
    {
        return PeriodoLectivo::query()->where('fecha_inicio', '>', $periodo->fecha_inicio)->exists();
    }

    /** La actividad de matrícula anticipada del año (null si no se ha puesto precio). */
    public function de(PeriodoLectivo $periodo): ?Actividad
    {
        $concepto = $this->conceptoId();
        if (! $concepto) {
            return null;
        }

        return Actividad::query()->where('periodo_id', $periodo->id)
            ->whereHas('costos', fn ($q) => $q->where('concepto_id', $concepto))
            ->first();
    }

    /** Ids de las actividades de matrícula anticipada (para no copiarlas al abrir un año). */
    public function actividadIds(): array
    {
        $concepto = $this->conceptoId();

        return $concepto
            ? DB::table('actividad_costos')->where('concepto_id', $concepto)->distinct()->pluck('actividad_id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    /**
     * Pone (o cambia) el precio. El último grado queda en 0: egresa y no se reinscribe.
     * Cambiar el precio no toca los cargos ya generados (regla 7).
     */
    public function guardar(PeriodoLectivo $periodo, string $monto): Actividad
    {
        return DB::transaction(function () use ($periodo, $monto) {
            $concepto = $this->concepto();
            if (! $concepto->activo) {
                $concepto->update(['activo' => true]);
            }
            $actividad = $this->de($periodo) ?? Actividad::create([
                'periodo_id' => $periodo->id,
                'nombre' => 'Matrícula '.self::siguiente($periodo).' (anticipada)',
                'descripcion' => 'Matrícula del año siguiente pagada por adelantado.',
                'fecha' => null,
                'obligatoria' => false,
            ]);

            $actividad->costos()->delete();
            $actividad->costos()->create(['concepto_id' => $concepto->id, 'grado_id' => null, 'seccion_id' => null, 'sexo' => null, 'monto' => $monto]);
            $ultimo = Grado::query()->orderByDesc('orden')->value('id');
            if ($ultimo) {
                $actividad->costos()->create(['concepto_id' => $concepto->id, 'grado_id' => $ultimo, 'seccion_id' => null, 'sexo' => null, 'monto' => 0]);
            }

            return $actividad;
        });
    }

    /**
     * Cuántos la tienen en el año: cargos vigentes y cuántos están pagados por completo.
     *
     * @return array{cargos:int, pagadas:int}
     */
    public function resumen(PeriodoLectivo $periodo): array
    {
        $concepto = $this->conceptoId();
        if (! $concepto) {
            return ['cargos' => 0, 'pagadas' => 0];
        }

        $fila = DB::table('cargos as c')->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
            ->leftJoinSub(
                DB::table('pago_detalles as pd')->join('pagos as p', 'p.id', '=', 'pd.pago_id')->where('p.anulado', 0)
                    ->groupBy('pd.cargo_id')->selectRaw('pd.cargo_id, SUM(pd.monto_aplicado) AS pagado'),
                'pg', 'pg.cargo_id', '=', 'c.id')
            ->where('m.periodo_id', $periodo->id)->where('c.concepto_id', $concepto)->where('c.anulado', 0)
            ->selectRaw('COUNT(*) AS cargos, SUM(COALESCE(pg.pagado, 0) >= c.monto - c.descuento) AS pagadas')
            ->first();

        return ['cargos' => (int) $fila->cargos, 'pagadas' => (int) $fila->pagadas];
    }

    /**
     * De estas matrículas, las que ya tienen la matrícula cubierta: su alumno tiene el cargo de matrícula
     * anticipada (vigente) en el año inmediatamente anterior.
     *
     * @param  list<int>  $matriculaIds
     * @return list<int>
     */
    public function cubiertas(array $matriculaIds): array
    {
        $concepto = $this->conceptoId();
        if (! $concepto || ! $matriculaIds) {
            return [];
        }

        $cubiertas = [];
        $matriculas = Matricula::query()->whereIn('matriculas.id', $matriculaIds)
            ->join('periodos_lectivos as p', 'p.id', '=', 'matriculas.periodo_id')
            ->get(['matriculas.id', 'matriculas.alumno_id', 'p.fecha_inicio']);

        foreach ($matriculas->groupBy('fecha_inicio') as $inicio => $grupo) {
            $anterior = PeriodoLectivo::query()->where('fecha_inicio', '<', $inicio)->orderByDesc('fecha_inicio')->value('id');
            if (! $anterior) {
                continue;
            }
            $conAnticipada = DB::table('cargos as c')->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
                ->where('m.periodo_id', $anterior)->whereIn('m.alumno_id', $grupo->pluck('alumno_id')->all())
                ->where('c.concepto_id', $concepto)->where('c.anulado', 0)
                ->pluck('m.alumno_id')->map(fn ($id) => (int) $id)->flip();
            foreach ($grupo as $m) {
                if ($conAnticipada->has((int) $m->alumno_id)) {
                    $cubiertas[] = (int) $m->id;
                }
            }
        }

        return $cubiertas;
    }
}
