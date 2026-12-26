<?php

namespace App\Servicios\Matricula;

use App\Models\Matricula;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Cupo de las secciones (regla: no superar secciones.cupo_maximo al matricular).
 *
 * Ocupan cupo las matrículas en los estados de config('matricula.estados_que_ocupan_cupo')
 * (por defecto todas menos la retirada). El conteo se hace en SQL (withCount / count).
 */
final class Cupos
{
    /** @return list<string> */
    public function estados(): array
    {
        return array_values(config('matricula.estados_que_ocupan_cupo', ['pendiente', 'activa', 'finalizada']));
    }

    /** Lugares ocupados en la sección. */
    public function ocupados(int $seccionId): int
    {
        return Matricula::query()->where('seccion_id', $seccionId)->whereIn('estado', $this->estados())->count();
    }

    /**
     * Secciones de un año con su grado, ordenadas por grado y nombre; cada una trae
     * `ocupados` (withCount) y `disponibles`.
     *
     * @return Collection<int, Seccion>
     */
    public function delAnio(int $periodoId): Collection
    {
        $secciones = Seccion::query()
            ->select('secciones.*')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->where('secciones.periodo_id', $periodoId)
            ->with('grado:id,nombre,orden')
            ->withCount(['matriculas as ocupados' => fn (Builder $q) => $q->whereIn('estado', $this->estados())])
            ->orderBy('grados.orden')
            ->orderBy('secciones.nombre')
            ->get();

        $secciones->each(fn (Seccion $s) => $s->setAttribute('disponibles', max(0, $s->cupo_maximo - (int) $s->ocupados)));

        return $secciones;
    }

    /**
     * Comprueba, con la sección bloqueada, que caben $lugares más. Llamar dentro de DB::transaction().
     *
     * @throws ValidationException
     */
    public function asegurar(int $seccionId, int $lugares = 1, string $campo = 'seccion_id'): void
    {
        $seccion = Seccion::query()->with('grado:id,nombre')->lockForUpdate()->findOrFail($seccionId);
        $libres = $seccion->cupo_maximo - $this->ocupados($seccion->id);

        if ($lugares > $libres) {
            $nombre = self::nombre($seccion);
            throw ValidationException::withMessages([$campo => $libres <= 0
                ? "La sección {$nombre} ya está llena (cupo de {$seccion->cupo_maximo})."
                : ($libres === 1 ? "En {$nombre} solo queda 1 cupo." : "En {$nombre} solo quedan {$libres} cupos.")]);
        }
    }

    /** "Primero A" (necesita el grado cargado). */
    public static function nombre(Seccion $seccion): string
    {
        return trim(($seccion->grado?->nombre ?? '').' '.$seccion->nombre);
    }
}
