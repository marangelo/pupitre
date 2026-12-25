<?php

namespace Database\Factories;

use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Tarifa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). (concepto_id, periodo_id, grado_id) es único.
 *
 * @extends Factory<Tarifa>
 */
class TarifaFactory extends Factory
{
    protected $model = Tarifa::class;

    public function definition(): array
    {
        return [
            'concepto_id' => ConceptoCobro::factory()->mensualidad(),
            'periodo_id' => PeriodoLectivo::factory(),
            'grado_id' => Grado::factory(),
            'monto' => fake()->randomFloat(2, 100, 2000),
        ];
    }
}
