<?php

namespace App\Servicios\Matricula;

use App\Models\PeriodoLectivo;
use App\Servicios\Academico\PeriodoActual;
use Illuminate\Support\Carbon;

/**
 * Años lectivos que usan las pantallas de Matrícula: el elegido (o el actual), el anterior
 * y la fecha de referencia para saber qué docente está vigente en un año.
 */
final class AniosLectivos
{
    public function __construct(private readonly PeriodoActual $actual) {}

    /** El año pedido por id (si existe) o el actual. */
    public function elegido(mixed $id): ?PeriodoLectivo
    {
        $periodo = is_numeric($id) ? PeriodoLectivo::find((int) $id) : null;

        return $periodo ?? $this->actual->obtener();
    }

    /** El año que empezó justo antes de $periodo. */
    public function anterior(PeriodoLectivo $periodo): ?PeriodoLectivo
    {
        return PeriodoLectivo::query()
            ->where('fecha_inicio', '<', $periodo->fecha_inicio->toDateString())
            ->orderByDesc('fecha_inicio')
            ->first();
    }

    /** Para los selectores: [id => nombre], el más reciente primero. @return array<int, string> */
    public function opciones(): array
    {
        return PeriodoLectivo::query()->orderByDesc('fecha_inicio')->pluck('nombre', 'id')->all();
    }

    /** Hoy, llevado dentro del rango del año (su inicio si aún no empieza, su fin si ya terminó). */
    /** Mensaje si la fecha cae fuera del año lectivo (asignaciones, guías y relevos van dentro del año). */
    public static function fueraDelAnio(PeriodoLectivo $periodo, mixed $fecha): ?string
    {
        $f = Carbon::parse($fecha)->startOfDay();
        if ($f->betweenIncluded($periodo->fecha_inicio, $periodo->fecha_fin)) {
            return null;
        }

        return "La fecha debe estar dentro del año lectivo {$periodo->nombre} (del {$periodo->fecha_inicio->format('d/m/Y')} al {$periodo->fecha_fin->format('d/m/Y')}).";
    }

    public function fechaReferencia(PeriodoLectivo $periodo): Carbon
    {
        $hoy = now()->startOfDay();

        return match (true) {
            $hoy->lt($periodo->fecha_inicio) => $periodo->fecha_inicio->copy(),
            $hoy->gt($periodo->fecha_fin) => $periodo->fecha_fin->copy(),
            default => $hoy,
        };
    }
}
