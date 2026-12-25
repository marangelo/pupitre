<?php

namespace Database\Factories;

use App\Models\ComponenteNota;
use App\Models\PeriodoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). (periodo_id, nombre) es único.
 * Para un año completo: acumulativo() (70) y examen() (30) con el mismo periodo.
 *
 * @extends Factory<ComponenteNota>
 */
class ComponenteNotaFactory extends Factory
{
    protected $model = ComponenteNota::class;

    public function definition(): array
    {
        return [
            'periodo_id' => PeriodoLectivo::factory(),
            'nombre' => fake()->unique()->numerify('Componente ####'),
            'porcentaje' => 50,
        ];
    }

    public function acumulativo(): static
    {
        return $this->state(['nombre' => 'Acumulativo', 'porcentaje' => 70]);
    }

    public function examen(): static
    {
        return $this->state(['nombre' => 'Examen', 'porcentaje' => 30]);
    }
}
