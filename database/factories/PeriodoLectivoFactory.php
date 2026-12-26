<?php

namespace Database\Factories;

use App\Models\PeriodoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). Nunca datos reales: hay datos de menores.
 *
 * @extends Factory<PeriodoLectivo>
 */
class PeriodoLectivoFactory extends Factory
{
    protected $model = PeriodoLectivo::class;

    public function definition(): array
    {
        $anio = fake()->numberBetween(2020, 2040);

        return [
            // nombre es único: el número inventado evita choques entre pruebas.
            'nombre' => fake()->unique()->numerify('Periodo ######'),
            'fecha_inicio' => "{$anio}-02-01",
            'fecha_fin' => "{$anio}-11-30",
            'nota_minima' => 60,
        ];
    }

    /** Periodo con el nombre del año (ej.: «2027»), de febrero a noviembre. */
    public function anio(int $anio): static
    {
        return $this->state([
            'nombre' => (string) $anio,
            'fecha_inicio' => "{$anio}-02-01",
            'fecha_fin' => "{$anio}-11-30",
        ]);
    }
}
