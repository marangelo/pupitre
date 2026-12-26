<?php

namespace App\Servicios\Academico;

use App\Models\ComponenteNota;
use App\Models\Corte;
use App\Models\PeriodoLectivo;
use App\Models\Semestre;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Estructura de un año lectivo: 2 semestres, 4 cortes (1 y 2 en el semestre I; 3 y 4 en el II)
 * y los componentes de nota (Acumulativo / Examen).
 *
 * Las fechas se validan antes, en los Form Requests (CalendarioRequest).
 * El cierre de cortes no se hace aquí: lo hace el módulo Notas.
 */
final class EstructuraAnio
{
    public const SEMESTRES = [1, 2];

    /** Corte => semestre al que pertenece. */
    public const CORTES = [1 => 1, 2 => 1, 3 => 2, 4 => 2];

    /**
     * Fechas sugeridas: el año dividido en 4 partes iguales (una por corte). Las fechas reales están
     * pendientes (docs/pendientes.md); el administrador las corrige.
     *
     * @return array{semestres: array<int, array{fecha_inicio:string, fecha_fin:string}>, cortes: array<int, array{fecha_inicio:string, fecha_fin:string}>}
     */
    public function fechasSugeridas(PeriodoLectivo $periodo): array
    {
        $inicio = Carbon::parse($periodo->fecha_inicio)->startOfDay();
        $fin = Carbon::parse($periodo->fecha_fin)->startOfDay();
        $dias = max(3, $inicio->diffInDays($fin) + 1);

        $cortes = [];
        $desde = $inicio->copy();
        foreach (array_keys(self::CORTES) as $n) {
            $hasta = $n === 4 ? $fin->copy() : $inicio->copy()->addDays((int) floor($dias * $n / 4) - 1);
            $cortes[$n] = ['fecha_inicio' => $desde->toDateString(), 'fecha_fin' => $hasta->toDateString()];
            $desde = $hasta->copy()->addDay();
        }

        return [
            'semestres' => [
                1 => ['fecha_inicio' => $cortes[1]['fecha_inicio'], 'fecha_fin' => $cortes[2]['fecha_fin']],
                2 => ['fecha_inicio' => $cortes[3]['fecha_inicio'], 'fecha_fin' => $cortes[4]['fecha_fin']],
            ],
            'cortes' => $cortes,
        ];
    }

    /**
     * Crea de una vez los 2 semestres, los 4 cortes y, si el año aún no tiene, los componentes.
     *
     * @param  array<int, array{fecha_inicio:string, fecha_fin:string}>  $semestres  [1 => …, 2 => …]
     * @param  array<int, array{fecha_inicio:string, fecha_fin:string}>  $cortes  [1 => …, 4 => …]
     * @param  list<array{nombre:string, porcentaje:numeric}>  $componentes
     */
    public function crear(PeriodoLectivo $periodo, array $semestres, array $cortes, array $componentes = []): void
    {
        DB::transaction(function () use ($periodo, $semestres, $cortes, $componentes) {
            if ($periodo->semestres()->lockForUpdate()->exists()) {
                throw new RuntimeException("El año {$periodo->nombre} ya tiene semestres.");
            }

            $creados = [];
            foreach (self::SEMESTRES as $n) {
                $creados[$n] = Semestre::create([
                    'periodo_id' => $periodo->id,
                    'numero' => $n,
                    'fecha_inicio' => $semestres[$n]['fecha_inicio'],
                    'fecha_fin' => $semestres[$n]['fecha_fin'],
                ]);
            }

            foreach (self::CORTES as $n => $semestre) {
                Corte::create([
                    'semestre_id' => $creados[$semestre]->id,
                    'numero' => $n,
                    'fecha_inicio' => $cortes[$n]['fecha_inicio'],
                    'fecha_fin' => $cortes[$n]['fecha_fin'],
                    'cerrado' => false,
                ]);
            }

            if ($componentes && ! $periodo->componentesNota()->exists()) {
                foreach ($componentes as $c) {
                    ComponenteNota::create(['periodo_id' => $periodo->id, 'nombre' => trim($c['nombre']), 'porcentaje' => $c['porcentaje']]);
                }
            }
        });
    }

    /**
     * Cambia las fechas de los semestres y cortes que ya existen (no toca el estado abierto/cerrado).
     *
     * @param  array<int, array{fecha_inicio:string, fecha_fin:string}>  $semestres
     * @param  array<int, array{fecha_inicio:string, fecha_fin:string}>  $cortes
     */
    public function actualizarCalendario(PeriodoLectivo $periodo, array $semestres, array $cortes): void
    {
        DB::transaction(function () use ($periodo, $semestres, $cortes) {
            $periodo->semestres()->with('cortes')->get()->each(function (Semestre $s) use ($semestres, $cortes) {
                if (isset($semestres[$s->numero])) {
                    $s->update($semestres[$s->numero]);
                }
                $s->cortes->each(fn (Corte $c) => isset($cortes[$c->numero]) && $c->update($cortes[$c->numero]));
            });
        });
    }

    /**
     * Deja los componentes del año como vienen en $filas: actualiza los que traen id, crea los nuevos
     * y borra los que ya no están (la validación impide borrar uno con evaluaciones).
     *
     * @param  list<array{id?:int|string|null, nombre:string, porcentaje:numeric}>  $filas
     */
    public function guardarComponentes(PeriodoLectivo $periodo, array $filas): void
    {
        DB::transaction(function () use ($periodo, $filas) {
            $actuales = $periodo->componentesNota()->lockForUpdate()->get()->keyBy('id');
            $quedan = collect($filas)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

            // Primero se borran y se renombran a un nombre temporal, para que el índice único
            // (periodo_id, nombre) no choque si se intercambian nombres.
            $actuales->except($quedan)->each->delete();
            foreach ($actuales->only($quedan) as $c) {
                $c->update(['nombre' => '~'.$c->id]);
            }

            foreach ($filas as $f) {
                $datos = ['nombre' => trim($f['nombre']), 'porcentaje' => $f['porcentaje']];
                if (! empty($f['id']) && $actuales->has((int) $f['id'])) {
                    $actuales[(int) $f['id']]->update($datos);
                } else {
                    ComponenteNota::create(['periodo_id' => $periodo->id] + $datos);
                }
            }
        });
    }
}
