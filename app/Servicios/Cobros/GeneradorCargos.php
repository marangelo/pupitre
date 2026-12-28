<?php

namespace App\Servicios\Cobros;

use App\Enums\EstadoMatricula;
use App\Enums\Sexo;
use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Cargo;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\Tarifa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Genera los cargos (la base no los genera). docs/reglas-de-negocio.md, Cobros y pagos.
 *
 *  - Matrícula y papelería: un cargo por matrícula, una sola vez. La matrícula no se genera si el alumno
 *    ya la pagó por adelantado el año anterior (MatriculaAnticipada).
 *  - Mensualidad: un cargo por mes, con mes = primer día del mes. Meses: config('cobros.meses')
 *    (pueden pasar del fin de clases, p. ej. diciembre) o, si es null, los del año lectivo. Supuesto: se generan todas al matricular (config cobros.mensualidades_al_matricular).
 *  - Actividades: solo a los participantes elegidos, con el precio más específico
 *    (sección > grado > general; en cada nivel primero el del sexo del alumno).
 *
 * El precio se copia al cargo (regla 7): cambiar una tarifa después no toca los cargos.
 * Es idempotente: lo que ya existe (aunque esté anulado) no se vuelve a crear; así una mensualidad
 * anulada por retiro no reaparece. No calcula mora (cobros.mora_activa: pendiente).
 */
final class GeneradorCargos
{
    private const TIPOS_DE_TARIFA = [TipoConcepto::Matricula, TipoConcepto::Papeleria, TipoConcepto::Mensualidad];

    public function __construct(private readonly MatriculaAnticipada $anticipada) {}

    /** Matrícula, papelería y mensualidades de una matrícula. */
    public function paraMatricula(Matricula $matricula, ?Carbon $hoy = null): ResultadoGeneracion
    {
        $hoy = ($hoy ?? Carbon::today())->copy()->startOfDay();
        $r = new ResultadoGeneracion;

        DB::transaction(function () use ($matricula, $hoy, $r) {
            // Bloquea la matrícula: dos personas generando a la vez no duplican cargos.
            $m = Matricula::query()->whereKey($matricula->id)->lockForUpdate()
                ->with(['seccion:id,grado_id,nombre', 'seccion.grado:id,nombre', 'periodo:id,nombre,fecha_inicio,fecha_fin'])
                ->firstOrFail();

            if (! in_array($m->estado, [EstadoMatricula::Pendiente, EstadoMatricula::Activa], true)) {
                $r->avisar("La matrícula está {$m->estado->etiqueta()}: no se le generan cargos.");

                return;
            }

            $tarifas = Tarifa::query()
                ->join('conceptos_cobro as co', 'co.id', '=', 'tarifas.concepto_id')
                ->where('tarifas.periodo_id', $m->periodo_id)
                ->where('tarifas.grado_id', $m->seccion->grado_id)
                ->where('co.activo', true)
                ->whereIn('co.tipo', array_map(fn (TipoConcepto $t) => $t->value, self::TIPOS_DE_TARIFA))
                ->select('tarifas.id', 'tarifas.concepto_id', 'tarifas.monto', 'co.nombre as concepto', 'co.tipo as tipo')
                ->get();

            $existentes = Cargo::query()
                ->join('conceptos_cobro as co', 'co.id', '=', 'cargos.concepto_id')
                ->where('cargos.matricula_id', $m->id)
                ->get(['cargos.concepto_id', 'cargos.mes', 'cargos.anulado', 'co.tipo as tipo']);

            $grado = $m->seccion->grado->nombre;
            $anio = $m->periodo->nombre;
            $cubierta = in_array($m->id, $this->anticipada->cubiertas([$m->id]), true);

            foreach (self::TIPOS_DE_TARIFA as $tipo) {
                if ($tipo === TipoConcepto::Matricula && $cubierta) {
                    $r->existentes++; // ya la pagó por adelantado en el año anterior

                    continue;
                }
                $deTipo = $tarifas->where('tipo', $tipo->value);
                if ($deTipo->isEmpty()) {
                    $r->avisar("Falta la tarifa de {$tipo->etiqueta()} para {$grado} en {$anio}.");

                    continue;
                }

                foreach ($deTipo as $tarifa) {
                    if ((float) $tarifa->monto <= 0) {
                        $r->avisar("La tarifa de {$tarifa->concepto} para {$grado} es C\$0: no se genera cargo.");

                        continue;
                    }

                    $tipo === TipoConcepto::Mensualidad
                        ? $this->mensualidades($m, $tarifa, $existentes, $hoy, $r)
                        : $this->unaVez($m, $tarifa, $tipo, $existentes, $hoy, $r);
                }
            }
        });

        return $r;
    }

    /** Todas las matrículas pendientes o activas de una sección. */
    public function paraSeccion(Seccion $seccion, ?Carbon $hoy = null): ResultadoGeneracion
    {
        $total = new ResultadoGeneracion;

        $seccion->matriculas()
            ->whereIn('estado', [EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value])
            ->select('id')
            ->orderBy('id')
            ->each(fn (Matricula $m) => $total->sumar($this->paraMatricula($m, $hoy)));

        return $total;
    }

    /**
     * Cargos de una actividad a los participantes elegidos (matrículas del año de la actividad).
     * La tabla de participantes no existe (pendiente: actividad_participantes): se eligen a mano.
     *
     * @param  list<int>  $matriculaIds
     */
    public function paraActividad(Actividad $actividad, array $matriculaIds, ?Carbon $hoy = null): ResultadoGeneracion
    {
        $hoy = ($hoy ?? Carbon::today())->copy()->startOfDay();
        $r = new ResultadoGeneracion;

        DB::transaction(function () use ($actividad, $matriculaIds, $hoy, $r) {
            $costos = ActividadCosto::query()
                ->join('conceptos_cobro as co', 'co.id', '=', 'actividad_costos.concepto_id')
                ->where('actividad_costos.actividad_id', $actividad->id)
                ->select('actividad_costos.*', 'co.nombre as concepto')
                ->get();

            if ($costos->isEmpty()) {
                $r->avisar('La actividad no tiene precios: agrega al menos uno.');

                return;
            }

            $matriculas = Matricula::query()
                ->join('alumnos as al', 'al.id', '=', 'matriculas.alumno_id')
                ->join('secciones as s', 's.id', '=', 'matriculas.seccion_id')
                ->whereIn('matriculas.id', array_map('intval', $matriculaIds) ?: [0])
                ->where('matriculas.periodo_id', $actividad->periodo_id)
                ->whereIn('matriculas.estado', [EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value])
                ->lockForUpdate()
                ->get(['matriculas.id', 'matriculas.seccion_id', 's.grado_id', 'al.sexo', 'al.nombres', 'al.apellidos']);

            $ya = Cargo::query()
                ->where('actividad_id', $actividad->id)
                ->whereIn('matricula_id', $matriculas->pluck('id')->all() ?: [0])
                ->get(['matricula_id', 'concepto_id'])
                ->map(fn (Cargo $c) => $c->matricula_id.'-'.$c->concepto_id)
                ->flip();

            $emision = $hoy->toDateString();
            $vence = $actividad->fecha && $actividad->fecha->greaterThanOrEqualTo($hoy)
                ? $actividad->fecha->toDateString()
                : $hoy->copy()->addDays((int) config('cobros.dias_vencimiento_actividad', 15))->toDateString();

            foreach ($matriculas as $m) {
                $sexo = $m->getRawOriginal('sexo');
                foreach ($costos->groupBy('concepto_id') as $conceptoId => $delConcepto) {
                    if ($ya->has($m->id.'-'.$conceptoId)) {
                        $r->existentes++;

                        continue;
                    }

                    $costo = self::precioMasEspecifico($delConcepto, (int) $m->seccion_id, (int) $m->grado_id, $sexo);
                    if (! $costo) {
                        $r->avisar("{$m->nombres} {$m->apellidos}: no hay precio de «{$delConcepto->first()->concepto}» que le corresponda.");

                        continue;
                    }
                    if ((float) $costo->monto <= 0) {
                        continue; // gratis para este alumno
                    }

                    Cargo::create([
                        'matricula_id' => $m->id,
                        'concepto_id' => (int) $conceptoId,
                        'actividad_id' => $actividad->id,
                        'mes' => null,
                        'descripcion' => mb_substr($actividad->nombre === $costo->concepto ? $actividad->nombre : "{$actividad->nombre} · {$costo->concepto}", 0, 150),
                        'monto' => $costo->monto, // copia del precio (regla 7)
                        'descuento' => 0,
                        'fecha_emision' => $emision,
                        'fecha_vencimiento' => $vence,
                    ]);
                    $r->creados++;
                }
            }

            $omitidas = count(array_unique($matriculaIds)) - $matriculas->count();
            if ($omitidas > 0) {
                $r->avisar("{$omitidas} matrícula(s) no son de {$actividad->periodo()->value('nombre')} o no están activas: se omitieron.");
            }
        });

        return $r;
    }

    /**
     * Precio más específico para un alumno: sección, luego grado, luego general;
     * en cada nivel, primero el del sexo del alumno.
     *
     * @param  Collection<int, ActividadCosto>  $costos  precios de un mismo concepto de la actividad
     */
    public static function precioMasEspecifico(Collection $costos, int $seccionId, int $gradoId, Sexo|string|null $sexo): ?ActividadCosto
    {
        $sexo = $sexo instanceof Sexo ? $sexo->value : $sexo;

        return $costos
            ->filter(fn (ActividadCosto $c) => ($c->seccion_id === null || (int) $c->seccion_id === $seccionId)
                && ($c->grado_id === null || (int) $c->grado_id === $gradoId)
                && ($c->sexo === null || $c->sexo->value === $sexo))
            ->sortBy(fn (ActividadCosto $c) => [$c->seccion_id === null ? 1 : 0, $c->grado_id === null ? 1 : 0, $c->sexo === null ? 1 : 0, $c->id])
            ->first();
    }

    /**
     * Meses que se cobran en el año lectivo (primer día de cada mes).
     * Con cobros.meses se cobran esos meses desde el mes de inicio hasta diciembre del año en que
     * termina, aunque las clases acaben antes (el colegio cobra de enero a diciembre).
     *
     * @return list<Carbon>
     */
    public static function mesesDelPeriodo(Carbon $inicio, Carbon $fin): array
    {
        $permitidos = config('cobros.meses');
        $hasta = $permitidos === null ? $fin : $fin->copy()->endOfYear();
        $meses = [];
        for ($m = $inicio->copy()->startOfMonth(); $m->lessThanOrEqualTo($hasta); $m->addMonth()) {
            if ($permitidos === null || in_array($m->month, $permitidos, true)) {
                $meses[] = $m->copy();
            }
        }

        return $meses;
    }

    private function unaVez(Matricula $m, Tarifa $tarifa, TipoConcepto $tipo, Collection $existentes, Carbon $hoy, ResultadoGeneracion $r): void
    {
        // Una sola vez por matrícula: ni el mismo concepto (aunque esté anulado) ni otro vigente del mismo tipo.
        $ya = $existentes->contains(fn ($c) => (int) $c->concepto_id === (int) $tarifa->concepto_id)
            || $existentes->contains(fn ($c) => $c->tipo === $tipo->value && ! $c->anulado);
        if ($ya) {
            $r->existentes++;

            return;
        }

        $inicio = $m->periodo->fecha_inicio;
        Cargo::create([
            'matricula_id' => $m->id,
            'concepto_id' => $tarifa->concepto_id,
            'actividad_id' => null,
            'mes' => null,
            'descripcion' => "{$tarifa->concepto} {$m->periodo->nombre}",
            'monto' => $tarifa->monto, // copia del precio (regla 7)
            'descuento' => 0,
            'fecha_emision' => $hoy->toDateString(),
            'fecha_vencimiento' => ($inicio->greaterThan($hoy) ? $inicio : $hoy)->toDateString(),
        ]);
        $existentes->push((object) ['concepto_id' => $tarifa->concepto_id, 'mes' => null, 'anulado' => false, 'tipo' => $tipo->value]);
        $r->creados++;
    }

    private function mensualidades(Matricula $m, Tarifa $tarifa, Collection $existentes, Carbon $hoy, ResultadoGeneracion $r): void
    {
        $alMatricular = (bool) config('cobros.mensualidades_al_matricular', true);
        $dia = config('cobros.dia_vencimiento_mensualidad');

        $hechos = $existentes->where('concepto_id', $tarifa->concepto_id)
            ->map(fn ($c) => $c->mes ? Carbon::parse($c->mes)->format('Y-m') : null)
            ->filter()->flip();

        foreach (self::mesesDelPeriodo($m->periodo->fecha_inicio, $m->periodo->fecha_fin) as $mes) {
            if (! $alMatricular && $mes->greaterThan($hoy->copy()->startOfMonth())) {
                break; // mes a mes: solo hasta el mes en curso
            }
            if ($hechos->has($mes->format('Y-m'))) {
                $r->existentes++;

                continue;
            }

            $vence = $dia ? $mes->copy()->day(min((int) $dia, $mes->daysInMonth)) : $mes->copy()->endOfMonth();
            Cargo::create([
                'matricula_id' => $m->id,
                'concepto_id' => $tarifa->concepto_id,
                'actividad_id' => null,
                'mes' => $mes->toDateString(),
                'descripcion' => mb_substr($tarifa->concepto.' '.$mes->locale('es')->isoFormat('MMMM YYYY'), 0, 150),
                'monto' => $tarifa->monto, // copia del precio (regla 7)
                'descuento' => 0,
                'fecha_emision' => $hoy->toDateString(),
                'fecha_vencimiento' => $vence->toDateString(),
            ]);
            $r->creados++;
        }
    }
}
