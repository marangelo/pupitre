<?php

namespace Database\Factories;

use App\Models\Actividad;
use App\Models\PeriodoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). (periodo_id, nombre) es único.
 *
 * @extends Factory<Actividad>
 */
class ActividadFactory extends Factory
{
    protected $model = Actividad::class;

    public function definition(): array
    {
        return [
            'periodo_id' => PeriodoLectivo::factory(),
            'nombre' => fake()->randomElement(['Paseo', 'Marchas patrias', 'Feria científica', 'Día del niño']).' '.fake()->unique()->numerify('####'),
            'descripcion' => null,
            'fecha' => null,
            'obligatoria' => false,
        ];
    }

    public function obligatoria(): static
    {
        return $this->state(['obligatoria' => true]);
    }
}
