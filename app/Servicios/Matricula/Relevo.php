<?php

namespace App\Servicios\Matricula;

use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Materia;
use App\Models\SeccionGuia;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Historial de docentes por materia (asignaciones) y de docentes guía (seccion_guias).
 *
 * Regla 3: los relevos no se sobrescriben. Se llena fecha_fin (último día del docente saliente)
 * y motivo_fin en el registro vigente y se crea otro para el que entra. Las notas se conservan.
 * Reglas entre tablas: un solo docente a la vez por sección y materia (un guía por sección),
 * fechas sin cruce y fecha_fin >= fecha_inicio.
 */
final class Relevo
{
    /** Docente nuevo para una materia de una sección. */
    public function asignar(int $seccionId, int $materiaId, int $docenteId, DateTimeInterface|string $desde, DateTimeInterface|string|null $hasta = null): Asignacion
    {
        $inicio = Carbon::parse($desde)->startOfDay();
        $fin = $hasta ? Carbon::parse($hasta)->startOfDay() : null;

        return DB::transaction(function () use ($seccionId, $materiaId, $docenteId, $inicio, $fin) {
            $this->sinCruce(Asignacion::query()->where('materia_id', $materiaId), $seccionId, $inicio, $fin, null, 'fecha_inicio');

            return Asignacion::create([
                'seccion_id' => $seccionId, 'materia_id' => $materiaId, 'docente_id' => $docenteId,
                'fecha_inicio' => $inicio->toDateString(), 'fecha_fin' => $fin?->toDateString(),
            ]);
        });
    }

    /** Docente guía para una sección sin guía en esas fechas. */
    /**
     * Varias materias de una sección a la vez: [materia_id => docente_id], misma fecha de inicio.
     * Todas o ninguna: si una se cruza con otra asignación, no se guarda nada.
     *
     * @param  array<int, int>  $docentes
     * @return int cuántas se asignaron
     */
    public function asignarVarias(int $seccionId, array $docentes, DateTimeInterface|string $desde): int
    {
        $nombres = Materia::query()->whereIn('id', array_keys($docentes))->pluck('nombre', 'id');

        return DB::transaction(function () use ($seccionId, $docentes, $desde, $nombres) {
            foreach ($docentes as $materiaId => $docenteId) {
                try {
                    $this->asignar($seccionId, (int) $materiaId, (int) $docenteId, $desde);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['docentes' => ($nombres[$materiaId] ?? 'Materia').': '.collect($e->errors())->flatten()->first()]);
                }
            }

            return count($docentes);
        });
    }

    public function asignarGuia(int $seccionId, int $docenteId, DateTimeInterface|string $desde): SeccionGuia
    {
        $inicio = Carbon::parse($desde)->startOfDay();

        return DB::transaction(function () use ($seccionId, $docenteId, $inicio) {
            $this->sinCruce(SeccionGuia::query(), $seccionId, $inicio, null, null, 'fecha_inicio');

            return SeccionGuia::create(['seccion_id' => $seccionId, 'docente_id' => $docenteId, 'fecha_inicio' => $inicio->toDateString()]);
        });
    }

    /**
     * Relevo: $actual termina el día anterior a $desde y se crea el registro del docente que entra.
     *
     * @template T of Asignacion|SeccionGuia
     *
     * @param  T  $actual
     * @return T
     */
    public function relevar(Asignacion|SeccionGuia $actual, int $docenteId, DateTimeInterface|string $desde, string $motivo): Asignacion|SeccionGuia
    {
        $inicio = Carbon::parse($desde)->startOfDay();

        return DB::transaction(function () use ($actual, $docenteId, $inicio, $motivo) {
            /** @var Asignacion|SeccionGuia $actual */
            $actual = $actual->newQuery()->lockForUpdate()->findOrFail($actual->getKey());

            if ((int) $actual->docente_id === $docenteId) {
                throw ValidationException::withMessages(['docente_id' => 'Elige un docente distinto del actual.']);
            }
            if ($inicio->lte($actual->fecha_inicio)) {
                throw ValidationException::withMessages(['fecha' => 'El relevo debe ser posterior al inicio del docente actual ('.$actual->fecha_inicio->format('d/m/Y').').']);
            }
            if ($actual->fecha_fin && $actual->fecha_fin->lt($inicio)) {
                throw ValidationException::withMessages(['fecha' => 'El docente actual ya terminó el '.$actual->fecha_fin->format('d/m/Y').': asigna uno nuevo en lugar de un relevo.']);
            }

            $finOriginal = $actual->fecha_fin;
            $actual->update(['fecha_fin' => $inicio->copy()->subDay()->toDateString(), 'motivo_fin' => $motivo]);

            $consulta = $actual instanceof Asignacion ? Asignacion::query()->where('materia_id', $actual->materia_id) : SeccionGuia::query();
            $this->sinCruce($consulta, $actual->seccion_id, $inicio, $finOriginal, $actual->getKey(), 'fecha');

            $datos = ['seccion_id' => $actual->seccion_id, 'docente_id' => $docenteId, 'fecha_inicio' => $inicio->toDateString(), 'fecha_fin' => $finOriginal?->toDateString()];

            return $actual instanceof Asignacion
                ? Asignacion::create($datos + ['materia_id' => $actual->materia_id])
                : SeccionGuia::create($datos);
        });
    }

    /** Termina un registro vigente: $fin es el último día del docente. */
    public function cerrar(Asignacion|SeccionGuia $registro, DateTimeInterface|string $fin, string $motivo): void
    {
        $dia = Carbon::parse($fin)->startOfDay();

        DB::transaction(function () use ($registro, $dia, $motivo) {
            /** @var Asignacion|SeccionGuia $registro */
            $registro = $registro->newQuery()->lockForUpdate()->findOrFail($registro->getKey());

            if ($dia->lt($registro->fecha_inicio)) {
                throw ValidationException::withMessages(['fecha_fin' => 'La fecha de cierre no puede ser anterior al inicio ('.$registro->fecha_inicio->format('d/m/Y').').']);
            }
            if ($registro->fecha_fin && $registro->fecha_fin->lte($dia)) {
                throw ValidationException::withMessages(['fecha_fin' => 'Ya terminó el '.$registro->fecha_fin->format('d/m/Y').'.']);
            }

            $registro->update(['fecha_fin' => $dia->toDateString(), 'motivo_fin' => $motivo]);
        });
    }

    /**
     * El docente deja el colegio: cierra todas sus asignaciones y guías vigentes al $fin.
     *
     * @return array{asignaciones: int, guias: int}
     */
    public function cerrarTodas(Docente $docente, DateTimeInterface|string $fin, string $motivo): array
    {
        $dia = Carbon::parse($fin)->toDateString();

        return DB::transaction(function () use ($docente, $dia, $motivo) {
            $futuras = Asignacion::query()->where('docente_id', $docente->id)->where('fecha_inicio', '>', $dia)->count()
                + SeccionGuia::query()->where('docente_id', $docente->id)->where('fecha_inicio', '>', $dia)->count();
            if ($futuras > 0) {
                throw ValidationException::withMessages(['fecha_fin' => "Tiene {$futuras} ".($futuras === 1 ? 'asignación que empieza' : 'asignaciones que empiezan').' después de esa fecha. Elige una fecha posterior o ciérralas una por una.']);
            }

            $abiertas = fn (Builder $q) => $q->where('docente_id', $docente->id)->vigentes($dia)
                ->where(fn (Builder $w) => $w->whereNull('fecha_fin')->orWhere('fecha_fin', '>', $dia));
            $cambios = ['fecha_fin' => $dia, 'motivo_fin' => $motivo];

            return [
                'asignaciones' => $abiertas(Asignacion::query())->update($cambios),
                'guias' => $abiertas(SeccionGuia::query())->update($cambios),
            ];
        });
    }

    /**
     * Falla si en la sección (y materia, si $consulta la filtra) hay otro registro cuyas fechas se
     * cruzan con [$inicio, $fin] (fin vacío = sin fin).
     *
     * @param  Builder<Asignacion>|Builder<SeccionGuia>  $consulta
     */
    private function sinCruce(Builder $consulta, int $seccionId, Carbon $inicio, ?Carbon $fin, mixed $excepto, string $campo): void
    {
        $choque = $consulta
            ->with('docente:id,nombres,apellidos')
            ->where('seccion_id', $seccionId)
            ->when($excepto, fn (Builder $q) => $q->whereKeyNot($excepto))
            ->where('fecha_inicio', '<=', ($fin ?? Carbon::create(9999, 12, 31))->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $inicio->toDateString()))
            ->orderBy('fecha_inicio')
            ->first();

        if ($choque) {
            $hasta = $choque->fecha_fin ? 'al '.$choque->fecha_fin->format('d/m/Y') : 'sin fecha de fin';
            throw ValidationException::withMessages([$campo => "Las fechas se cruzan con {$choque->docente->nombres} {$choque->docente->apellidos} (del {$choque->fecha_inicio->format('d/m/Y')} {$hasta}). Haz un relevo o cierra esa asignación primero."]);
        }
    }
}
