<?php

namespace Database\Factories;

use App\Models\Escala;
use App\Models\Materia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Materia>
 */
class MateriaFactory extends Factory
{
    protected $model = Materia::class;

    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->numerify('MAT-#####'),
            'nombre' => fake()->randomElement(['Lengua y Literatura', 'Matemática', 'Ciencias Naturales', 'Estudios Sociales', 'Inglés', 'Educación Física', 'Creciendo en Valores']),
            'escala_id' => Escala::factory(),
            'orden_boletin' => fake()->numberBetween(1, 30),
        ];
    }
}
