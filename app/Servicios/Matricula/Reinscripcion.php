<?php

namespace App\Servicios\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Models\Matricula;
use App\Models\Seccion;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Pasar a continuidad": matricula en un año nuevo a los alumnos de una sección del año anterior.
 *
 *  - Candidatos: matrícula activa o finalizada en la sección de origen, alumno activo y sin matrícula
 *    en el año de destino (una sola matrícula por alumno y año).
 *  - Todo en una transacción, con la sección de destino bloqueada: si no caben todos, no se crea ninguna.
 */
final class Reinscripcion
{
    public function __construct(private readonly Cupos $cupos) {}

    /**
     * Matrículas de origen que se pueden pasar al año de destino, ordenadas por apellidos.
     *
     * @return Collection<int, Matricula>
     */
    public function candidatos(Seccion $origen, int $periodoDestinoId): Collection
    {
        return $this->consultaCandidatos($origen, $periodoDestinoId)
            ->with('alumno:id,codigo,nombres,apellidos')
            ->join('alumnos', 'alumnos.id', '=', 'matriculas.alumno_id')
            ->orderBy('alumnos.apellidos')
            ->orderBy('alumnos.nombres')
            ->select('matriculas.*')
            ->get();
    }

    /**
     * Crea las matrículas de continuidad. Los alumnos elegidos que no son candidatos (ya matriculados
     * en el destino, retirados, de otra sección) se omiten y se cuentan.
     *
     * @param  list<int>  $alumnoIds
     * @return array{creadas: int, omitidas: int}
     *
     * @throws ValidationException si la sección de destino no tiene cupo para todos
     */
    public function ejecutar(Seccion $origen, Seccion $destino, array $alumnoIds, DateTimeInterface|string $fecha): array
    {
        $alumnoIds = array_values(array_unique(array_map('intval', $alumnoIds)));
        $dia = Carbon::parse($fecha)->toDateString();

        return DB::transaction(function () use ($origen, $destino, $alumnoIds, $dia) {
            $validos = $this->consultaCandidatos($origen, $destino->periodo_id)
                ->whereIn('matriculas.alumno_id', $alumnoIds)
                ->lockForUpdate()
                ->pluck('matriculas.alumno_id')
                ->all();

            if ($validos) {
                $this->cupos->asegurar($destino->id, count($validos), 'alumnos');
            }

            $estado = EstadoMatricula::tryFrom((string) config('matricula.estado_inicial')) ?? EstadoMatricula::Activa;
            foreach ($validos as $alumnoId) {
                Matricula::create([
                    'alumno_id' => $alumnoId,
                    'seccion_id' => $destino->id,
                    'periodo_id' => $destino->periodo_id,
                    'fecha_matricula' => $dia,
                    'tipo' => TipoIngreso::Continuidad,
                    'estado' => $estado,
                ]);
            }

            return ['creadas' => count($validos), 'omitidas' => count($alumnoIds) - count($validos)];
        });
    }

    /** @return Builder<Matricula> */
    private function consultaCandidatos(Seccion $origen, int $periodoDestinoId): Builder
    {
        return Matricula::query()
            ->where('matriculas.seccion_id', $origen->id)
            ->whereIn('matriculas.estado', [EstadoMatricula::Activa->value, EstadoMatricula::Finalizada->value])
            ->whereHas('alumno', fn (Builder $q) => $q->where('activo', true))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('matriculas as destino')
                ->whereColumn('destino.alumno_id', 'matriculas.alumno_id')
                ->where('destino.periodo_id', $periodoDestinoId));
    }
}
