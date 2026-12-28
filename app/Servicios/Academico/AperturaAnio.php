<?php

namespace App\Servicios\Academico;

use App\Models\Actividad;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Servicios\Cobros\MatriculaAnticipada;
use App\Servicios\Matricula\Reinscripcion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Abrir un año lectivo a partir del anterior, en un solo paso (pantalla "Abrir año").
 *
 * Se copia tal cual: calendario (corrido un año, mismo día de la semana), componentes de nota,
 * secciones con su cupo, las clases (docente de cada materia en cada sección) y, si se elige, los
 * precios y algunas actividades. Lo único que se decide en pantalla es el guía de cada sección.
 * Los alumnos pasan todos al grado siguiente (en el colegio nadie reprueba: confirmado dic. 2026);
 * los del último grado egresan. Quien pagó la matrícula por adelantado (MatriculaAnticipada) no la vuelve
 * a deber; ese cobro no se copia al año nuevo.
 *
 * Todo en una transacción: si algo falla (p. ej. no caben los alumnos en una sección), no se crea nada.
 * Los registros del año nuevo son filas nuevas: no se toca nada del año de origen (regla 3).
 */
final class AperturaAnio
{
    public function __construct(
        private readonly EstructuraAnio $estructura,
        private readonly Reinscripcion $reinscripcion,
        private readonly MatriculaAnticipada $anticipada,
    ) {}

    /** Año del que se parte: el más reciente que tenga calendario. */
    public function origenSugerido(): ?PeriodoLectivo
    {
        return PeriodoLectivo::query()->whereHas('semestres')->orderByDesc('fecha_inicio')->first();
    }

    /** La misma fecha un año después, movida al mismo día de la semana más cercano (lunes sigue en lunes). */
    public static function correr(mixed $fecha): Carbon
    {
        $f = Carbon::parse($fecha)->startOfDay();
        $nueva = $f->copy()->addYear();
        $dif = ($f->dayOfWeek - $nueva->dayOfWeek + 7) % 7; // 0..6 días hacia adelante

        return $dif <= 3 ? $nueva->addDays($dif) : $nueva->subDays(7 - $dif);
    }

    /**
     * Lo que se propone copiar, para llenar la pantalla.
     *
     * @return array<string, mixed>
     */
    public function propuesta(PeriodoLectivo $origen): array
    {
        $cortes = DB::table('cortes as c')->join('semestres as s', 's.id', '=', 'c.semestre_id')
            ->where('s.periodo_id', $origen->id)->orderBy('c.numero')
            ->get(['c.numero', 'c.fecha_inicio', 'c.fecha_fin'])
            ->mapWithKeys(fn ($c) => [(int) $c->numero => [
                'fecha_inicio' => self::correr($c->fecha_inicio)->toDateString(),
                'fecha_fin' => self::correr($c->fecha_fin)->toDateString(),
            ]])->all();

        $secciones = $this->secciones($origen);
        $sinAnticipada = $this->anticipada->actividadIds() ?: [0];
        $llegan = $this->llegadas($origen, $secciones);

        $clases = DB::table('asignaciones as a')->join('secciones as s', 's.id', '=', 'a.seccion_id')
            ->join('docentes as d', 'd.id', '=', 'a.docente_id')
            ->where('s.periodo_id', $origen->id)->whereNull('a.fecha_fin')
            ->selectRaw('SUM(d.activo = 1) AS activas, SUM(d.activo = 0) AS inactivas')->first();

        return [
            'nombre' => is_numeric($origen->nombre) ? (string) ((int) $origen->nombre + 1) : '',
            'nota_minima' => $origen->nota_minima,
            'cortes' => $cortes,
            'componentes' => DB::table('componentes_nota')->where('periodo_id', $origen->id)->orderByDesc('porcentaje')->get(['nombre', 'porcentaje']),
            'secciones' => $secciones->map(fn ($s) => $s + ['llegan' => $llegan[$s['id']] ?? 0])->all(),
            'clases' => (int) $clases->activas,
            'clasesInactivas' => (int) $clases->inactivas,
            'materias' => $this->clasesPorMateria($origen),
            'tarifas' => DB::table('tarifas')->where('periodo_id', $origen->id)->count(),
            'precios' => DB::table('tarifas as t')->join('conceptos_cobro as co', 'co.id', '=', 't.concepto_id')
                ->where('t.periodo_id', $origen->id)
                ->groupBy('co.id', 'co.nombre', 'co.tipo')
                ->orderByRaw("FIELD(co.tipo, 'matricula', 'papeleria', 'mensualidad')")
                ->selectRaw('co.nombre, co.tipo, MIN(t.monto) AS minimo, MAX(t.monto) AS maximo, COUNT(*) AS grados')
                ->get(),
            'totalGrados' => DB::table('secciones')->where('periodo_id', $origen->id)->distinct()->count('grado_id'),
            'actividades' => Actividad::where('periodo_id', $origen->id)->whereNotIn('id', $sinAnticipada)->withCount('costos')->orderBy('fecha')->orderBy('nombre')->get(['id', 'nombre', 'fecha', 'obligatoria']),
            // Libros y otros cobros (no paseos ni ferias) se repiten cada año: vienen marcados.
            'actividadesFijas' => DB::table('actividades as a')->join('actividad_costos as ac', 'ac.actividad_id', '=', 'a.id')
                ->join('conceptos_cobro as co', 'co.id', '=', 'ac.concepto_id')->where('a.periodo_id', $origen->id)->whereNotIn('a.id', $sinAnticipada)
                ->groupBy('a.id')->havingRaw("SUM(co.tipo <> 'otro') = 0")->pluck('a.id')->map(fn ($id) => (int) $id)->all(),
            'pasan' => array_sum($llegan),
            'anticipadas' => $this->anticipada->resumen($origen),
            'egresan' => $secciones->where('orden', $secciones->max('orden'))->sum('alumnos'),
            'docentes' => DB::table('docentes')->where('activo', 1)->orderBy('nombres')->orderBy('apellidos')
                ->get(['id', 'nombres', 'apellidos'])->mapWithKeys(fn ($d) => [$d->id => trim($d->nombres.' '.$d->apellidos)])->all(),
        ];
    }

    /**
     * Abre el año. $d: nombre, cortes [1..4 => fecha_inicio, fecha_fin], guias [seccion_origen_id => docente_id|null],
     * materias (ids: se copian sus clases), copiar_precios, reinscribir (bool), actividades (ids del año de origen).
     *
     * @return array{periodo: PeriodoLectivo, secciones:int, clases:int, guias:int, tarifas:int, actividades:int, alumnos:int}
     */
    public function abrir(PeriodoLectivo $origen, array $d): array
    {
        return DB::transaction(function () use ($origen, $d) {
            $cortes = $d['cortes'];
            $periodo = PeriodoLectivo::create([
                'nombre' => $d['nombre'],
                'fecha_inicio' => $cortes[1]['fecha_inicio'],
                'fecha_fin' => $cortes[4]['fecha_fin'],
                'nota_minima' => $origen->nota_minima,
            ]);
            $inicio = $periodo->fecha_inicio->toDateString();

            $componentes = DB::table('componentes_nota')->where('periodo_id', $origen->id)->get(['nombre', 'porcentaje'])
                ->map(fn ($c) => ['nombre' => $c->nombre, 'porcentaje' => $c->porcentaje])->all();
            $this->estructura->crear($periodo, [
                1 => ['fecha_inicio' => $cortes[1]['fecha_inicio'], 'fecha_fin' => $cortes[2]['fecha_fin']],
                2 => ['fecha_inicio' => $cortes[3]['fecha_inicio'], 'fecha_fin' => $cortes[4]['fecha_fin']],
            ], $cortes, $componentes);

            // Secciones: las mismas (grado, nombre, cupo). $mapa: sección de origen => sección nueva.
            $mapa = [];
            foreach (DB::table('secciones')->where('periodo_id', $origen->id)->get(['id', 'grado_id', 'nombre', 'cupo_maximo']) as $s) {
                $mapa[$s->id] = DB::table('secciones')->insertGetId(['grado_id' => $s->grado_id, 'periodo_id' => $periodo->id, 'nombre' => $s->nombre, 'cupo_maximo' => $s->cupo_maximo]);
            }

            // Clases: de las materias elegidas, el docente vigente en cada sección, si sigue activo.
            $clases = 0;
            if (! empty($d['materias'])) {
                $filas = DB::table('asignaciones as a')->join('docentes as d', 'd.id', '=', 'a.docente_id')
                    ->whereIn('a.seccion_id', array_keys($mapa) ?: [0])->whereIn('a.materia_id', $d['materias'])->whereNull('a.fecha_fin')->where('d.activo', 1)
                    ->get(['a.seccion_id', 'a.materia_id', 'a.docente_id'])
                    ->map(fn ($a) => ['seccion_id' => $mapa[$a->seccion_id], 'materia_id' => $a->materia_id, 'docente_id' => $a->docente_id, 'fecha_inicio' => $inicio])->all();
                DB::table('asignaciones')->insert($filas);
                $clases = count($filas);
            }

            // Guías: lo que se eligió en pantalla.
            $guias = 0;
            foreach ($d['guias'] ?? [] as $origenId => $docenteId) {
                if ($docenteId && isset($mapa[$origenId])) {
                    DB::table('seccion_guias')->insert(['seccion_id' => $mapa[$origenId], 'docente_id' => (int) $docenteId, 'fecha_inicio' => $inicio]);
                    $guias++;
                }
            }

            // Precios de matrícula, papelería y mensualidad (el monto se copia; los cargos se generan al cobrar).
            $tarifas = 0;
            if (! empty($d['copiar_precios'])) {
                $tarifas = DB::table('tarifas')->insertUsing(['concepto_id', 'periodo_id', 'grado_id', 'monto'],
                    DB::table('tarifas')->selectRaw('concepto_id, ?, grado_id, monto', [$periodo->id])->where('periodo_id', $origen->id));
            }

            // Actividades elegidas, con la fecha corrida un año y sus mismos precios.
            $actividades = 0;
            foreach (Actividad::where('periodo_id', $origen->id)->whereIn('id', $d['actividades'] ?? [])->whereNotIn('id', $this->anticipada->actividadIds() ?: [0])->with('costos')->get() as $a) {
                $nueva = Actividad::create(['periodo_id' => $periodo->id, 'nombre' => $a->nombre, 'fecha' => $a->fecha ? self::correr($a->fecha)->toDateString() : null, 'obligatoria' => $a->obligatoria]);
                foreach ($a->costos as $c) {
                    DB::table('actividad_costos')->insert([
                        'actividad_id' => $nueva->id, 'concepto_id' => $c->concepto_id, 'grado_id' => $c->grado_id,
                        'seccion_id' => $c->seccion_id ? ($mapa[$c->seccion_id] ?? null) : null, 'sexo' => $c->getRawOriginal('sexo'), 'monto' => $c->monto,
                    ]);
                }
                $actividades++;
            }

            // Alumnos: todos al grado siguiente; el último grado egresa.
            $alumnos = 0;
            if (! empty($d['reinscribir'])) {
                foreach ($this->destinos($origen, $mapa) as $origenId => $destinoId) {
                    $o = Seccion::findOrFail($origenId);
                    $ids = $this->reinscripcion->candidatos($o, $periodo->id)->pluck('alumno_id')->all();
                    if ($ids) {
                        $alumnos += $this->reinscripcion->ejecutar($o, Seccion::findOrFail($destinoId), $ids, now())['creadas'];
                    }
                }
            }

            return ['periodo' => $periodo, 'secciones' => count($mapa), 'clases' => $clases, 'guias' => $guias, 'tarifas' => $tarifas, 'actividades' => $actividades, 'alumnos' => $alumnos];
        });
    }

    /**
     * Clases vigentes agrupadas por materia (en el orden del boletín): en qué secciones va, quién la da
     * y si ese docente sigue activo (las de inactivos no se copian).
     *
     * @return list<array{id:int, materia:string, secciones:list<array{seccion:string, docente:string, activo:bool}>, docentes:list<string>, activas:int, inactivas:int}>
     */
    private function clasesPorMateria(PeriodoLectivo $origen): array
    {
        return DB::table('asignaciones as a')
            ->join('secciones as s', 's.id', '=', 'a.seccion_id')
            ->join('grados as g', 'g.id', '=', 's.grado_id')
            ->join('materias as m', 'm.id', '=', 'a.materia_id')
            ->join('docentes as d', 'd.id', '=', 'a.docente_id')
            ->where('s.periodo_id', $origen->id)->whereNull('a.fecha_fin')
            ->orderBy('m.orden_boletin')->orderBy('m.nombre')->orderBy('g.orden')->orderBy('s.nombre')
            ->get(['m.id as materia_id', 'm.nombre as materia', 'g.nombre as grado', 's.nombre as seccion', 'd.nombres', 'd.apellidos', 'd.activo'])
            ->groupBy('materia_id')
            ->map(function ($filas) {
                $secciones = $filas->map(fn ($f) => [
                    'seccion' => trim($f->grado.' '.$f->seccion),
                    'docente' => trim($f->nombres.' '.$f->apellidos),
                    'activo' => (bool) $f->activo,
                ]);

                return [
                    'id' => (int) $filas->first()->materia_id,
                    'materia' => $filas->first()->materia,
                    'secciones' => $secciones->values()->all(),
                    'docentes' => $secciones->where('activo', true)->pluck('docente')->unique()->values()->all(),
                    'activas' => $secciones->where('activo', true)->count(),
                    'inactivas' => $secciones->where('activo', false)->count(),
                ];
            })->values()->all();
    }

    /** Secciones del año con su grado, guía vigente y alumnos activos o finalizados. */
    private function secciones(PeriodoLectivo $origen)
    {
        return DB::table('secciones as s')->join('grados as g', 'g.id', '=', 's.grado_id')
            ->leftJoin('seccion_guias as sg', fn ($j) => $j->on('sg.seccion_id', '=', 's.id')->whereNull('sg.fecha_fin'))
            ->leftJoin('docentes as d', 'd.id', '=', 'sg.docente_id')
            ->where('s.periodo_id', $origen->id)
            ->orderBy('g.orden')->orderBy('s.nombre')
            ->get(['s.id', 's.nombre', 's.grado_id', 'g.nombre as grado', 'g.orden', 'sg.docente_id', 'd.activo as guia_activo', 'd.nombres', 'd.apellidos',
                DB::raw("(SELECT COUNT(*) FROM matriculas m WHERE m.seccion_id = s.id AND m.estado IN ('activa','finalizada')) AS alumnos")])
            ->map(fn ($s) => [
                'id' => (int) $s->id, 'nombre' => trim($s->grado.' '.$s->nombre), 'grado_id' => (int) $s->grado_id, 'orden' => (int) $s->orden,
                'guia_id' => $s->docente_id && $s->guia_activo ? (int) $s->docente_id : null,
                'guia' => $s->docente_id ? trim($s->nombres.' '.$s->apellidos) : null,
                'alumnos' => (int) $s->alumnos,
            ]);
    }

    /** Cuántos alumnos llegan a cada sección (de origen, que es la misma del año nuevo) desde el grado anterior. */
    private function llegadas(PeriodoLectivo $origen, $secciones): array
    {
        $porId = $secciones->keyBy('id');
        $r = [];
        foreach ($this->destinos($origen, $secciones->pluck('id', 'id')->all()) as $desde => $hacia) {
            $r[$hacia] = ($r[$hacia] ?? 0) + $porId[$desde]['alumnos'];
        }

        return $r;
    }

    /**
     * Sección de origen => sección de destino (en $mapa: origen => la que le corresponde en el año nuevo):
     * el grado siguiente, la sección del mismo nombre o, si no hay, la primera. El último grado no tiene.
     *
     * @param  array<int, int>  $mapa
     * @return array<int, int>
     */
    private function destinos(PeriodoLectivo $origen, array $mapa): array
    {
        $secciones = DB::table('secciones as s')->join('grados as g', 'g.id', '=', 's.grado_id')
            ->where('s.periodo_id', $origen->id)->orderBy('s.nombre')->get(['s.id', 's.nombre', 'g.orden']);
        $porGrado = $secciones->groupBy('orden');
        $ordenes = $porGrado->keys()->map(fn ($o) => (int) $o)->sort()->values();

        $r = [];
        foreach ($secciones as $s) {
            $siguiente = $ordenes->first(fn ($o) => $o > (int) $s->orden);
            if ($siguiente === null) {
                continue; // último grado: egresa
            }
            $candidatas = $porGrado[$siguiente];
            $destino = $candidatas->firstWhere('nombre', $s->nombre) ?? $candidatas->first();
            if (isset($mapa[$destino->id])) {
                $r[(int) $s->id] = $mapa[$destino->id];
            }
        }

        return $r;
    }
}
