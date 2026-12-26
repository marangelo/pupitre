<?php

namespace App\Servicios\Academico;

use App\Models\PeriodoLectivo;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Año lectivo con el que trabaja la aplicación por defecto.
 *
 *   - El vigente: hoy cae entre su fecha_inicio y su fecha_fin.
 *   - Si ninguno está vigente (p. ej. en vacaciones), el más reciente: el de fecha_inicio mayor
 *     (en diciembre suele ser el año que viene, si ya se creó).
 *   - null si no hay ningún año lectivo.
 *
 * Uso (inyectado):
 *   public function index(PeriodoActual $actual) { $periodo = $actual->obtener(); }
 *   $actual->id();                          // int|null
 *   $actual->obtener('2027-05-10');         // el de esa fecha
 *
 * El resultado de "hoy" se guarda en la instancia: dentro de una petición se consulta una vez.
 */
final class PeriodoActual
{
    private ?PeriodoLectivo $deHoy = null;

    private bool $consultado = false;

    public function obtener(DateTimeInterface|string|null $fecha = null): ?PeriodoLectivo
    {
        if ($fecha === null && $this->consultado) {
            return $this->deHoy;
        }

        $dia = Carbon::parse($fecha ?? now())->toDateString();

        $periodo = PeriodoLectivo::query()->vigentes($dia)->orderByDesc('fecha_inicio')->orderByDesc('id')->first()
            ?? PeriodoLectivo::query()->orderByDesc('fecha_inicio')->orderByDesc('id')->first();

        if ($fecha === null) {
            $this->deHoy = $periodo;
            $this->consultado = true;
        }

        return $periodo;
    }

    public function id(DateTimeInterface|string|null $fecha = null): ?int
    {
        return $this->obtener($fecha)?->id;
    }
}
