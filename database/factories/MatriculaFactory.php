<?php

namespace Database\Factories;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Models\Alumno;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * periodo_id siempre sale de la sección (la llave foránea (seccion_id, periodo_id) lo exige):
 * para matricular en una sección dada basta con ->for($seccion) o ['seccion_id' => ...].
 *
 * @extends Factory<Matricula>
 */
class MatriculaFactory extends Factory
{
    protected $model = Matricula::class;

    public function definition(): array
    {
        return [
            'alumno_id' => Alumno::factory(),
            'seccion_id' => Seccion::factory(),
            'periodo_id' => fn (array $a) => Seccion::whereKey($a['seccion_id'])->value('periodo_id'),
            // Sin valor automático en la base: se envía siempre. Unos días antes de iniciar el año.
            'fecha_matricula' => fn (array $a) => Carbon::parse(PeriodoLectivo::whereKey($a['periodo_id'])->value('fecha_inicio'))
                ->subDays(fake()->numberBetween(1, 30))->toDateString(),
            'tipo' => TipoIngreso::Nuevo,
            'estado' => EstadoMatricula::Activa,
            'colegio_procedencia' => null,
            'fecha_retiro' => null,
            'motivo_retiro' => null,
            'observaciones' => null,
        ];
    }

    public function pendiente(): static
    {
        return $this->state(['estado' => EstadoMatricula::Pendiente]);
    }

    public function finalizada(): static
    {
        return $this->state(['estado' => EstadoMatricula::Finalizada]);
    }

    /** Retirada durante el año: con fecha (después de la matrícula) y motivo. */
    public function retirada(string $motivo = 'Cambio de domicilio'): static
    {
        return $this->state([
            'estado' => EstadoMatricula::Retirada,
            'fecha_retiro' => fn (array $a) => Carbon::parse($a['fecha_matricula'])->addMonths(3)->toDateString(),
            'motivo_retiro' => $motivo,
        ]);
    }

    /** Viene de otro colegio. */
    public function traslado(): static
    {
        return $this->state([
            'tipo' => TipoIngreso::Traslado,
            'colegio_procedencia' => 'Colegio '.fake()->lastName(),
        ]);
    }

    public function tipo(TipoIngreso $tipo): static
    {
        return $this->state(['tipo' => $tipo]);
    }
}
