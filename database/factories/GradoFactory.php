<?php

namespace Database\Factories;

use App\Models\Grado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Grado>
 */
class GradoFactory extends Factory
{
    protected $model = Grado::class;

    public function definition(): array
    {
        // nombre y orden son únicos.
        return [
            'nombre' => fake()->unique()->numerify('Grado #####'),
            'orden' => fake()->unique()->numberBetween(1000, 9999999),
        ];
    }
}
