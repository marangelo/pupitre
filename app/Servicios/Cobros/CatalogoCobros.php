<?php

namespace App\Servicios\Cobros;

use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Tarifa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Cobros del año": todo lo que cobra el colegio en un año, en un solo lugar, sin cambiar las tablas.
 *
 *  - Cobros fijos (matrícula, papelería, mensualidad): conceptos_cobro + tarifas (precio por grado y año).
 *  - Actividades y otros cobros (paseo, libros, uniforme…): actividades + actividad_costos, con un
 *    concepto del mismo nombre (conceptos_cobro de tipo actividad u otro).
 *
 * Un precio "igual para todos" se guarda como una tarifa por grado (fijos) o un precio general (actividades).
 * Cambiar un precio no cambia los cargos ya generados (regla 7).
 */
final class CatalogoCobros
{
    public function __construct(private readonly MatriculaAnticipada $anticipada) {}

    public const FIJOS = [TipoConcepto::Matricula, TipoConcepto::Papeleria, TipoConcepto::Mensualidad];

    public static function esFijo(TipoConcepto $tipo): bool
    {
        return in_array($tipo, self::FIJOS, true);
    }

    /**
     * Lo que se muestra en la pantalla.
     *
     * @return array{fijos: Collection<int, array<string, mixed>>, actividades: Collection<int, array<string, mixed>>, inactivos: Collection<int, ConceptoCobro>}
     */
    public function delPeriodo(PeriodoLectivo $periodo, Collection $grados): array
    {
        $tipos = array_map(fn (TipoConcepto $t) => $t->value, self::FIJOS);

        // Cobros fijos: sus tarifas del año (pocas filas: conceptos × grados).
        $conceptos = ConceptoCobro::query()->whereIn('tipo', $tipos)
            ->orderByRaw("FIELD(tipo, 'matricula', 'papeleria', 'mensualidad')")->orderBy('nombre')
            ->get(['id', 'nombre', 'tipo', 'activo']);
        $tarifas = Tarifa::query()->where('periodo_id', $periodo->id)->whereIn('concepto_id', $conceptos->modelKeys() ?: [0])
            ->get(['concepto_id', 'grado_id', 'monto'])->groupBy('concepto_id');
        $cargos = DB::table('cargos as c')->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
            ->where('m.periodo_id', $periodo->id)->where('c.anulado', 0)
            ->whereIn('c.concepto_id', $conceptos->modelKeys() ?: [0])
            ->groupBy('c.concepto_id')->selectRaw('c.concepto_id, COUNT(*) AS n')->pluck('n', 'concepto_id');

        $fijos = $conceptos->where('activo', true)->map(function (ConceptoCobro $c) use ($tarifas, $grados, $cargos, $periodo) {
            $montos = ($tarifas->get($c->id) ?? collect())->mapWithKeys(fn (Tarifa $t) => [(int) $t->grado_id => (float) $t->monto])->all();
            $iguales = count(array_unique($montos)) === 1 && count($montos) === $grados->count();

            return [
                'clave' => 'concepto-'.$c->id,
                'concepto' => $c,
                'nombre' => $c->nombre,
                'tipo' => $c->tipo,
                'montos' => $montos,
                'faltan' => $grados->count() - count($montos),
                'resumen' => self::resumenPrecio($montos, $grados->count()),
                'cargos' => (int) ($cargos[$c->id] ?? 0),
                'datos' => [
                    'clave' => 'concepto-'.$c->id,
                    'accion' => route('catalogo.concepto.update', $c),
                    'tipo' => $c->tipo->value,
                    'nombre' => $c->nombre,
                    'modo' => $montos && ! $iguales ? 'grado' : 'todos',
                    'monto' => $iguales ? cantidad(reset($montos)) : '',
                    'montos' => array_map(fn ($m) => cantidad($m), $montos),
                    'periodo' => $periodo->id,
                ],
            ];
        })->values();

        // Actividades y otros cobros del año, con sus precios.
        // La matrícula anticipada tiene su propia fila (en "Para todos los alumnos").
        $actividades = Actividad::query()->where('periodo_id', $periodo->id)
            ->whereNotIn('id', $this->anticipada->actividadIds() ?: [0])
            ->with(['costos' => fn ($q) => $q->with('concepto:id,nombre,tipo')])
            ->withCount(['cargos', 'cargos as vigentes_count' => fn ($q) => $q->where('anulado', false)])
            ->orderByRaw('fecha IS NULL, fecha')->orderBy('nombre')
            ->get(['id', 'periodo_id', 'nombre', 'descripcion', 'fecha', 'obligatoria'])
            ->map(function (Actividad $a) use ($grados, $periodo) {
                $simple = self::esSimple($a->costos);
                $general = $a->costos->first(fn (ActividadCosto $c) => $c->grado_id === null && $c->seccion_id === null);
                $porGrado = $a->costos->whereNotNull('grado_id')->mapWithKeys(fn (ActividadCosto $c) => [(int) $c->grado_id => (float) $c->monto])->all();
                $tipo = $a->costos->first()?->concepto?->tipo ?? TipoConcepto::Actividad;

                return [
                    'clave' => 'actividad-'.$a->id,
                    'actividad' => $a,
                    'nombre' => $a->nombre,
                    'tipo' => $tipo,
                    'simple' => $simple,
                    'resumen' => $a->costos->isEmpty() ? null : self::resumenActividad($a->costos, $grados->count()),
                    'cargos' => (int) $a->vigentes_count,
                    'borrable' => (int) $a->cargos_count === 0,
                    'datos' => [
                        'clave' => 'actividad-'.$a->id,
                        'accion' => route('catalogo.actividad.update', $a),
                        'tipo' => $tipo->value,
                        'nombre' => $a->nombre,
                        'fecha' => $a->fecha?->toDateString(),
                        'obligatoria' => (bool) $a->obligatoria,
                        'modo' => $simple && $porGrado ? 'grado' : 'todos',
                        'monto' => $simple && $general ? cantidad($general->monto) : '',
                        'montos' => array_map(fn ($m) => cantidad($m), $porGrado),
                        'avanzado' => ! $simple,
                        'detalle' => route('actividades.show', $a),
                        'periodo' => $periodo->id,
                    ],
                ];
            });

        return [
            'fijos' => $fijos,
            'actividades' => $actividades,
            'inactivos' => $conceptos->where('activo', false)->values(),
        ];
    }

    /**
     * Crea o edita un cobro. $datos: tipo (TipoConcepto), nombre, fecha, obligatoria, modo (todos|grado),
     * monto, montos [grado_id => monto]. Devuelve el mensaje para la pantalla.
     */
    public function guardar(array $datos, PeriodoLectivo $periodo, ?ConceptoCobro $concepto = null, ?Actividad $actividad = null): string
    {
        $tipo = $datos['tipo'];
        $precios = self::preciosPorGrado($datos);

        return DB::transaction(function () use ($datos, $periodo, $concepto, $actividad, $tipo, $precios) {
            if (self::esFijo($tipo)) {
                $nuevo = ! $concepto;
                $concepto ??= ConceptoCobro::create(['nombre' => $datos['nombre'], 'tipo' => $tipo, 'activo' => true]);
                if (! $nuevo) {
                    $concepto->update(['nombre' => $datos['nombre']]);
                }
                $this->guardarTarifas($concepto, $periodo, $precios);

                return $nuevo
                    ? "Se creó «{$concepto->nombre}» con su precio de {$periodo->nombre}."
                    : "Se guardó «{$concepto->nombre}». Los cargos ya generados conservan su precio.";
            }

            // Actividad u otro cobro.
            $nuevo = ! $actividad;
            $valores = [
                'nombre' => $datos['nombre'],
                'fecha' => $datos['fecha'] ?? null,
                'obligatoria' => $tipo === TipoConcepto::Actividad && ! empty($datos['obligatoria']),
            ];
            if ($nuevo) {
                $actividad = Actividad::create($valores + ['periodo_id' => $periodo->id, 'descripcion' => null]);
            } else {
                $actividad->update($valores);
            }

            $costos = $actividad->costos()->get();
            if ($nuevo || self::esSimple($costos)) {
                $conceptoId = $costos->first()?->concepto_id ?? $this->conceptoPara($datos['nombre'], $tipo)->id;
                $actividad->costos()->delete();
                foreach ($precios['general'] !== null ? [null => $precios['general']] : $precios['grados'] as $gradoId => $monto) {
                    $actividad->costos()->create([
                        'concepto_id' => $conceptoId,
                        'grado_id' => $gradoId ?: null,
                        'seccion_id' => null,
                        'sexo' => null,
                        'monto' => $monto,
                    ]);
                }
            }

            return $nuevo
                ? "Se creó «{$actividad->nombre}». Caja ya puede agregárselo a los alumnos al cobrar."
                : "Se guardó «{$actividad->nombre}». Los cargos ya generados conservan su precio.";
        });
    }

    /**
     * Precio general o por grado, según el modo. Para cobros fijos "todos" se reparte a cada grado.
     *
     * @return array{general: ?string, grados: array<int, string>}
     */
    private static function preciosPorGrado(array $datos): array
    {
        $fmt = fn ($v) => number_format((float) $v, 2, '.', '');

        if (($datos['modo'] ?? 'todos') === 'todos') {
            return ['general' => $fmt($datos['monto']), 'grados' => []];
        }

        $grados = [];
        foreach ($datos['montos'] ?? [] as $gradoId => $monto) {
            if ($monto !== null && $monto !== '') {
                $grados[(int) $gradoId] = $fmt($monto);
            }
        }

        return ['general' => null, 'grados' => $grados];
    }

    /** Tarifas del año: "todos" pone el mismo precio a cada grado; "según el grado", vacío quita la tarifa. */
    private function guardarTarifas(ConceptoCobro $concepto, PeriodoLectivo $periodo, array $precios): void
    {
        $actuales = Tarifa::query()->where('periodo_id', $periodo->id)->where('concepto_id', $concepto->id)->get()->keyBy('grado_id');

        foreach (Grado::query()->pluck('id') as $gradoId) {
            $monto = $precios['general'] ?? ($precios['grados'][(int) $gradoId] ?? null);
            $actual = $actuales->get($gradoId);

            if ($monto === null) {
                $actual?->delete();
            } elseif ($actual) {
                if ($actual->monto !== $monto) {
                    $actual->update(['monto' => $monto]);
                }
            } else {
                Tarifa::create(['concepto_id' => $concepto->id, 'periodo_id' => $periodo->id, 'grado_id' => $gradoId, 'monto' => $monto]);
            }
        }
    }

    /** Concepto con ese nombre (se reutiliza año tras año) o uno nuevo del tipo dado. */
    private function conceptoPara(string $nombre, TipoConcepto $tipo): ConceptoCobro
    {
        $existente = ConceptoCobro::query()->where('nombre', $nombre)->first();
        if (! $existente) {
            return ConceptoCobro::create(['nombre' => $nombre, 'tipo' => $tipo, 'activo' => true]);
        }
        if (self::esFijo($existente->tipo)) {
            throw ValidationException::withMessages(['nombre' => "Ya existe «{$nombre}» como {$existente->tipo->etiqueta()}: usa otro nombre."]);
        }
        if (! $existente->activo) {
            $existente->update(['activo' => true]);
        }

        return $existente;
    }

    /** Precios que se editan desde la ventana: un solo concepto, sin sección ni sexo. */
    public static function esSimple(Collection $costos): bool
    {
        return $costos->pluck('concepto_id')->unique()->count() <= 1
            && $costos->every(fn (ActividadCosto $c) => $c->seccion_id === null && $c->sexo === null)
            && ! ($costos->contains(fn ($c) => $c->grado_id === null) && $costos->contains(fn ($c) => $c->grado_id !== null));
    }

    /** "C$920 en todos los grados", "C$500 a C$700 según el grado"… */
    private static function resumenPrecio(array $montos, int $totalGrados): ?string
    {
        if (! $montos) {
            return null;
        }
        $min = min($montos);
        $max = max($montos);
        $rango = $min === $max ? dinero($min) : dinero($min).' a '.dinero($max);

        return match (true) {
            $min === $max && count($montos) === $totalGrados => "{$rango} en todos los grados",
            $min === $max => "{$rango} en ".count($montos).' de '.$totalGrados.' grados',
            default => "{$rango} según el grado",
        };
    }

    private static function resumenActividad(Collection $costos, int $totalGrados): string
    {
        if ($costos->count() === 1 && $costos->first()->grado_id === null && $costos->first()->seccion_id === null && $costos->first()->sexo === null) {
            return dinero($costos->first()->monto).' para todos';
        }
        $min = (float) $costos->min('monto');
        $max = (float) $costos->max('monto');
        $rango = $min === $max ? dinero($min) : dinero($min).' a '.dinero($max);

        return self::esSimple($costos) && $costos->every(fn ($c) => $c->grado_id !== null)
            ? self::resumenPrecio($costos->mapWithKeys(fn ($c) => [(int) $c->grado_id => (float) $c->monto])->all(), $totalGrados)
            : "{$rango} según grado, sección o sexo";
    }
}
