<?php

namespace Database\Factories;

use App\Models\Escala;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Escala>
 */
class EscalaFactory extends Factory
{
    protected $model = Escala::class;

    public function definition(): array
    {
        return ['nombre' => fake()->unique()->numerify('Escala de prueba #####')];
    }
}
