<?php

namespace App\Console\Commands;

use App\Enums\EstadoMatricula;
use App\Models\Actividad;
use App\Models\Alumno;
use App\Models\Matricula;
use App\Servicios\Cobros\GeneradorCargos;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DEMOSTRACIÓN: da años anteriores a un alumno que ya existe, con notas, asistencia, cargos y recibos
 * inventados (todo pagado), para probar el historial del portal con una cuenta propia.
 *
 *   php artisan acm:demo-historial AL0000001
 *
 * Desde su primera matrícula va hacia atrás: el año anterior, un grado menos, en la primera sección de
 * ese grado. Se detiene donde no hay año, grado o sección. Usa las evaluaciones que ya tenga la sección
 * (las crea DemoSeeder). Los años agregados quedan finalizados. No corre en producción.
 * El alumno se elige al correrlo: ningún dato de una persona real queda en el código.
 */
class DemoHistorial extends Command
{
    protected $signature = 'acm:demo-historial {codigo : Código del alumno (p. ej. AL0000001)} {--anios=2 : Cuántos años anteriores agregar}';

    protected $description = 'Demostración: agrega años anteriores inventados a un alumno';

    public function handle(GeneradorCargos $generador): int
    {
        if (app()->environment('production')) {
            $this->error('Es solo para demostración: no corre en producción.');

            return self::FAILURE;
        }

        $alumno = Alumno::where('codigo', $this->argument('codigo'))->first();
        if (! $alumno) {
            $this->error('No hay un alumno con ese código.');

            return self::FAILURE;
        }

        $primera = DB::table('matriculas as m')->join('periodos_lectivos as p', 'p.id', '=', 'm.periodo_id')
            ->join('secciones as s', 's.id', '=', 'm.seccion_id')->join('grados as g', 'g.id', '=', 's.grado_id')
            ->where('m.alumno_id', $alumno->id)->orderBy('p.fecha_inicio')->first(['p.fecha_inicio', 'g.orden']);
        if (! $primera) {
            $this->error('El alumno no tiene matrícula: matricúlalo primero en un año.');

            return self::FAILURE;
        }

        $encargado = DB::table('alumno_encargados')->where('alumno_id', $alumno->id)->orderByDesc('es_principal')->value('encargado_id');
        $cajero = (int) (DB::table('usuario_roles')->where('rol', 'caja')->value('usuario_id') ?? DB::table('usuario_roles')->where('rol', 'administrador')->value('usuario_id'));
        mt_srand(crc32($alumno->codigo));

        $inicio = $primera->fecha_inicio;
        $orden = (int) $primera->orden;
        for ($i = 0; $i < max(1, (int) $this->option('anios')); $i++) {
            $periodo = DB::table('periodos_lectivos')->where('fecha_inicio', '<', $inicio)->orderByDesc('fecha_inicio')->first();
            $orden--;
            $seccion = $periodo ? DB::table('secciones as s')->join('grados as g', 'g.id', '=', 's.grado_id')
                ->where('s.periodo_id', $periodo->id)->where('g.orden', $orden)->orderBy('s.nombre')->value('s.id') : null;
            if (! $seccion) {
                $this->warn($periodo ? "En {$periodo->nombre} no hay sección del grado anterior: se detiene." : 'No hay más años anteriores.');
                break;
            }

            DB::transaction(fn () => $this->anio($alumno, $periodo, $seccion, $encargado, $cajero, $generador));
            $this->info("{$periodo->nombre}: agregado.");
            $inicio = $periodo->fecha_inicio;
        }

        return self::SUCCESS;
    }

    private function anio(Alumno $alumno, object $periodo, int $seccion, ?int $encargado, int $cajero, GeneradorCargos $generador): void
    {
        $m = Matricula::create([
            'alumno_id' => $alumno->id, 'seccion_id' => $seccion, 'periodo_id' => $periodo->id,
            'fecha_matricula' => Carbon::parse($periodo->fecha_inicio)->subDays(12)->toDateString(),
            'tipo' => 'nuevo', 'estado' => EstadoMatricula::Activa,
        ]);
        // Los años siguientes ya no son de alumno nuevo: viene de este. El más antiguo queda como nuevo.
        DB::table('matriculas')->where('alumno_id', $alumno->id)->where('periodo_id', '!=', $periodo->id)->where('tipo', 'nuevo')
            ->whereIn('periodo_id', DB::table('periodos_lectivos')->select('id')->where('fecha_inicio', '>', $periodo->fecha_inicio))
            ->update(['tipo' => 'continuidad']);

        // Notas sobre las evaluaciones que ya tiene la sección; asistencia por corte.
        $evals = DB::table('evaluaciones as e')->join('cortes as c', 'c.id', '=', 'e.corte_id')
            ->where('e.seccion_id', $seccion)->get(['e.id', 'e.materia_id', 'e.puntaje_maximo', 'e.creado_por', 'c.fecha_fin']);
        $nivel = $this->normal(84, 5);
        $ajuste = [];
        $filas = [];
        foreach ($evals as $e) {
            $ajuste[$e->materia_id] ??= $this->normal(0, 6);
            $pct = min(1, max(0.4, ($nivel + $ajuste[$e->materia_id] + $this->normal(0, 6)) / 100));
            $filas[] = ['evaluacion_id' => $e->id, 'matricula_id' => $m->id, 'puntos' => round($pct * (float) $e->puntaje_maximo * 2) / 2,
                'registrado_por' => $e->creado_por, 'registrado_en' => Carbon::parse($e->fecha_fin)->subDays(2)];
        }
        foreach (array_chunk($filas, 1000) as $lote) {
            DB::table('calificaciones')->insert($lote);
        }
        $guia = DB::table('seccion_guias as g')->join('usuarios as u', 'u.docente_id', '=', 'g.docente_id')->where('g.seccion_id', $seccion)->value('u.id') ?? $cajero;
        foreach (DB::table('cortes as c')->join('semestres as s', 's.id', '=', 'c.semestre_id')->where('s.periodo_id', $periodo->id)->pluck('c.id') as $corte) {
            $faltas = max(0, (int) round($this->normal(1.5, 1.5)));
            DB::table('asistencias_corte')->insert(['matricula_id' => $m->id, 'corte_id' => $corte, 'porcentaje_asistencia' => max(80, 100 - $faltas * 2.5),
                'porcentaje_puntualidad' => max(75, min(100, round($this->normal(95, 4)))), 'inasistencias' => $faltas, 'registrado_por' => $guia]);
        }

        // Cargos del año (fijos, libros y actividades) y sus recibos, todo pagado.
        $generador->paraMatricula($m, Carbon::parse($m->fecha_matricula));
        foreach (Actividad::where('periodo_id', $periodo->id)->get() as $act) {
            $generador->paraActividad($act, [$m->id], Carbon::parse($act->fecha ?? $periodo->fecha_inicio)->subDays(21));
        }
        $cargos = DB::table('cargos as c')->join('conceptos_cobro as co', 'co.id', '=', 'c.concepto_id')->leftJoin('actividades as a', 'a.id', '=', 'c.actividad_id')
            ->where('c.matricula_id', $m->id)->where('c.anulado', 0)->get(['c.id', 'c.monto', 'c.descuento', 'c.mes', 'co.tipo', 'a.fecha']);
        $grupos = [];
        foreach ($cargos as $c) {
            $fecha = match (true) {
                in_array($c->tipo, ['matricula', 'papeleria', 'otro'], true) => Carbon::parse($m->fecha_matricula),
                (bool) $c->mes => Carbon::parse($c->mes)->addDays(mt_rand(0, 9)),
                default => Carbon::parse($c->fecha)->subDays(mt_rand(2, 10)),
            };
            $grupos[$fecha->min(Carbon::today())->toDateString()][$c->id] = number_format((float) $c->monto - (float) $c->descuento, 2, '.', '');
        }
        ksort($grupos);
        $prefijo = (string) config('cobros.recibo_prefijo', 'R-');
        $digitos = (int) config('cobros.recibo_digitos', 6);
        $n = (int) DB::table('pagos')->where('numero_recibo', 'like', $prefijo.'%')->max(DB::raw('CAST(SUBSTRING(numero_recibo, '.(strlen($prefijo) + 1).') AS UNSIGNED)'));
        foreach ($grupos as $fecha => $aplicar) {
            $id = DB::table('pagos')->insertGetId(['numero_recibo' => $prefijo.str_pad((string) ++$n, $digitos, '0', STR_PAD_LEFT), 'encargado_id' => $encargado,
                'fecha_pago' => $fecha, 'metodo' => 'efectivo', 'registrado_por' => $cajero, 'anulado' => false]);
            DB::table('pago_detalles')->insert(array_map(fn ($cargo, $monto) => ['pago_id' => $id, 'cargo_id' => $cargo, 'monto_aplicado' => $monto], array_keys($aplicar), $aplicar));
        }

        $m->forceFill(['estado' => EstadoMatricula::Finalizada])->save();
    }

    private function normal(float $media, float $desv): float
    {
        return $media + $desv * sqrt(-2 * log(max(1e-9, mt_rand() / mt_getrandmax()))) * cos(2 * M_PI * mt_rand() / mt_getrandmax());
    }
}
