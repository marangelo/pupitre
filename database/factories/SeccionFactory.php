<?php

namespace Database\Factories;

use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Seccion>
 */
class SeccionFactory extends Factory
{
    protected $model = Seccion::class;

    public function definition(): array
    {
        return [
            'grado_id' => Grado::factory(),
            'periodo_id' => PeriodoLectivo::factory(),
            // Único por grado y periodo.
            'nombre' => fake()->unique()->regexify('[A-Z][0-9]{3}'),
            'cupo_maximo' => 30,
        ];
    }
}
