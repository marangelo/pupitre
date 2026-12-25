<?php

namespace Database\Factories;

use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Materia;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Solo datos inventados (pruebas y desarrollo). Por defecto vigente desde el inicio del periodo de la sección.
 *
 * @extends Factory<Asignacion>
 */
class AsignacionFactory extends Factory
{
    protected $model = Asignacion::class;

    public function definition(): array
    {
        return [
            'seccion_id' => Seccion::factory(),
            'materia_id' => Materia::factory(),
            'docente_id' => Docente::factory(),
            'fecha_inicio' => fn (array $a) => Carbon::parse(PeriodoLectivo::whereKey(Seccion::whereKey($a['seccion_id'])->value('periodo_id'))->value('fecha_inicio'))->toDateString(),
            'fecha_fin' => null,
            'motivo_fin' => null,
        ];
    }

    /** Terminada (relevo): fecha_fin dos meses después del inicio si no se indica. */
    public function finalizada(?string $fechaFin = null, string $motivo = 'Cambio de sección'): static
    {
        return $this->state([
            'fecha_fin' => fn (array $a) => $fechaFin ?? Carbon::parse($a['fecha_inicio'])->addMonths(2)->toDateString(),
            'motivo_fin' => $motivo,
        ]);
    }
}
