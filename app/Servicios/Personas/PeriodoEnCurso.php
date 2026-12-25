<?php

namespace App\Servicios\Personas;

use App\Models\PeriodoLectivo;
use Illuminate\Support\Carbon;

/**
 * Año lectivo que se toma como "el actual" para mostrar el grado y la sección de un alumno.
 *
 * periodos_lectivos no tiene una marca de "año en curso": se usa el que contiene la fecha;
 * si ninguno la contiene (vacaciones), el último que ya empezó; si todos son futuros, el primero.
 */
final class PeriodoEnCurso
{
    private ?PeriodoLectivo $cache = null;

    private bool $buscado = false;

    public function obtener(?Carbon $fecha = null): ?PeriodoLectivo
    {
        if ($fecha === null && $this->buscado) {
            return $this->cache;
        }

        $dia = ($fecha ?? now())->toDateString();
        $columnas = ['id', 'nombre', 'fecha_inicio', 'fecha_fin'];

        $periodo = PeriodoLectivo::query()->select($columnas)
            ->where('fecha_inicio', '<=', $dia)->where('fecha_fin', '>=', $dia)
            ->orderByDesc('fecha_inicio')->first()
            ?? PeriodoLectivo::query()->select($columnas)->where('fecha_inicio', '<=', $dia)->orderByDesc('fecha_inicio')->first()
            ?? PeriodoLectivo::query()->select($columnas)->orderBy('fecha_inicio')->first();

        if ($fecha === null) {
            $this->cache = $periodo;
            $this->buscado = true;
        }

        return $periodo;
    }
}
