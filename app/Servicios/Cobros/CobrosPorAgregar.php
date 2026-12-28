<?php

namespace App\Servicios\Cobros;

use App\Enums\EstadoMatricula;
use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Matricula;
use App\Models\Tarifa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lo que caja puede agregarle a un alumno al cobrar: los cobros definidos en "Cobros del año" que
 * aún no tiene como cargo. No crea nada (lo crea GeneradorCargos al tocar "Agregar").
 *
 *  - Fijos: matrícula, papelería y mensualidades que faltan (misma regla que GeneradorCargos; la matrícula
 *    no se ofrece si ya se pagó por adelantado el año anterior).
 *  - Actividades y otros: los que tienen un precio para el alumno (sección > grado > general, y sexo)
 *    y que aún no se le cargaron.
 *
 * Son pocas matrículas (un alumno y sus hermanos), así que se calcula con pocas consultas.
 */
final class CobrosPorAgregar
{
    public function __construct(private readonly MatriculaAnticipada $anticipada) {}

    /**
     * @param  list<int>  $matriculaIds
     * @return list<array{matricula_id:int, alumno:string, seccion:string, periodo:string, fijos:?array{lineas:list<array{nombre:string, cantidad:int, monto:float}>, total:float}, actividades:list<array{id:int, nombre:string, total:float}>}>
     */
    public function para(array $matriculaIds, ?Carbon $hoy = null): array
    {
        $hoy = ($hoy ?? Carbon::today())->copy()->startOfDay();
        $matriculas = Matricula::query()
            ->whereIn('id', $matriculaIds ?: [0])
            ->whereIn('estado', [EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value])
            ->with(['alumno:id,nombres,apellidos,sexo', 'seccion:id,grado_id,nombre', 'seccion.grado:id,nombre', 'periodo:id,nombre,fecha_inicio,fecha_fin'])
            ->get(['id', 'alumno_id', 'seccion_id', 'periodo_id', 'estado']);
        if ($matriculas->isEmpty()) {
            return [];
        }

        $periodos = $matriculas->pluck('periodo_id')->unique()->values()->all();
        $tipos = array_map(fn (TipoConcepto $t) => $t->value, CatalogoCobros::FIJOS);

        $tarifas = Tarifa::query()
            ->join('conceptos_cobro as co', 'co.id', '=', 'tarifas.concepto_id')
            ->whereIn('tarifas.periodo_id', $periodos)
            ->whereIn('tarifas.grado_id', $matriculas->pluck('seccion.grado_id')->unique()->values()->all())
            ->where('co.activo', true)->whereIn('co.tipo', $tipos)
            ->orderByRaw("FIELD(co.tipo, 'matricula', 'papeleria', 'mensualidad')")
            ->get(['tarifas.periodo_id', 'tarifas.grado_id', 'tarifas.concepto_id', 'tarifas.monto', 'co.nombre as concepto', 'co.tipo as tipo'])
            ->groupBy(fn ($t) => $t->periodo_id.'-'.$t->grado_id);

        $cargos = DB::table('cargos as c')->join('conceptos_cobro as co', 'co.id', '=', 'c.concepto_id')
            ->whereIn('c.matricula_id', $matriculas->modelKeys())
            ->get(['c.matricula_id', 'c.concepto_id', 'c.actividad_id', 'c.mes', 'c.anulado', 'co.tipo'])
            ->groupBy('matricula_id');

        $actividades = Actividad::query()->whereIn('periodo_id', $periodos)
            ->whereHas('costos')
            ->with(['costos' => fn ($q) => $q->join('conceptos_cobro as co', 'co.id', '=', 'actividad_costos.concepto_id')
                ->where('co.activo', true)->select('actividad_costos.*')])
            ->orderByRaw('fecha IS NULL, fecha')->orderBy('nombre')
            ->get(['id', 'periodo_id', 'nombre', 'fecha']);

        $alMatricular = (bool) config('cobros.mensualidades_al_matricular', true);
        $cubiertas = array_flip($this->anticipada->cubiertas($matriculas->modelKeys()));
        $resultado = [];

        foreach ($matriculas as $m) {
            $ya = $cargos->get($m->id, collect());

            // Fijos que faltan.
            $lineas = [];
            foreach ($tarifas->get($m->periodo_id.'-'.$m->seccion->grado_id, collect()) as $t) {
                if ($t->tipo === TipoConcepto::Matricula->value && isset($cubiertas[$m->id])) {
                    continue;
                }
                if ($t->tipo === TipoConcepto::Mensualidad->value) {
                    $hechos = $ya->where('concepto_id', $t->concepto_id)->pluck('mes')->filter()->map(fn ($mes) => substr((string) $mes, 0, 7))->flip();
                    $faltan = 0;
                    foreach (GeneradorCargos::mesesDelPeriodo($m->periodo->fecha_inicio, $m->periodo->fecha_fin) as $mes) {
                        if (! $alMatricular && $mes->greaterThan($hoy->copy()->startOfMonth())) {
                            break;
                        }
                        $faltan += $hechos->has($mes->format('Y-m')) ? 0 : 1;
                    }
                } else {
                    $tiene = $ya->contains(fn ($c) => (int) $c->concepto_id === (int) $t->concepto_id)
                        || $ya->contains(fn ($c) => $c->tipo === $t->tipo && ! $c->anulado);
                    $faltan = $tiene ? 0 : 1;
                }
                if ($faltan > 0) {
                    $lineas[] = ['nombre' => $t->concepto, 'cantidad' => $faltan, 'monto' => (float) $t->monto];
                }
            }

            // Actividades y otros con precio para este alumno, que aún no tiene.
            $sexo = $m->alumno->getRawOriginal('sexo');
            $porActividad = [];
            foreach ($actividades->where('periodo_id', $m->periodo_id) as $a) {
                $total = 0.0;
                foreach ($a->costos->groupBy('concepto_id') as $conceptoId => $delConcepto) {
                    if ($ya->contains(fn ($c) => (int) $c->actividad_id === $a->id && (int) $c->concepto_id === (int) $conceptoId)) {
                        continue;
                    }
                    $costo = GeneradorCargos::precioMasEspecifico($delConcepto, (int) $m->seccion_id, (int) $m->seccion->grado_id, $sexo);
                    /** @var ActividadCosto|null $costo */
                    $total += $costo ? (float) $costo->monto : 0;
                }
                if ($total > 0) {
                    $porActividad[] = ['id' => $a->id, 'nombre' => $a->nombre, 'total' => $total];
                }
            }

            if ($lineas || $porActividad) {
                $resultado[] = [
                    'matricula_id' => $m->id,
                    'alumno' => $m->alumno->nombres.' '.$m->alumno->apellidos,
                    'seccion' => $m->seccion->grado->nombre.' '.$m->seccion->nombre,
                    'periodo' => $m->periodo->nombre,
                    'fijos' => $lineas ? ['lineas' => $lineas, 'total' => array_sum(array_map(fn ($l) => $l['cantidad'] * $l['monto'], $lineas))] : null,
                    'actividades' => $porActividad,
                ];
            }
        }

        return $resultado;
    }
}
