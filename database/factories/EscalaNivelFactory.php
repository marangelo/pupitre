<?php

namespace Database\Factories;

use App\Models\Escala;
use App\Models\EscalaNivel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). No arma escalas completas: los rangos
 * sin cruces ni huecos los valida la aplicación; usar rango() para armarlas a mano.
 *
 * @extends Factory<EscalaNivel>
 */
class EscalaNivelFactory extends Factory
{
    protected $model = EscalaNivel::class;

    public function definition(): array
    {
        return [
            'escala_id' => Escala::factory(),
            // codigo y minimo son únicos dentro de la escala.
            'codigo' => fake()->unique()->regexify('[A-Z]{2}[0-9]{2}'),
            'nombre' => 'Aprendizaje '.fake()->word(),
            'minimo' => $minimo = fake()->unique()->numberBetween(0, 100),
            'maximo' => fake()->numberBetween($minimo, 100),
        ];
    }

    public function rango(string $codigo, string $nombre, int $minimo, int $maximo): static
    {
        return $this->state(compact('codigo', 'nombre', 'minimo', 'maximo'));
    }
}
